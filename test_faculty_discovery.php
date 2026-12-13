
<?php

// Restrict diagnostic script to terminal access.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command-line access only.');
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/services/InstitutionService.php';
require_once __DIR__ . '/services/WebsiteExtractor.php';

try {

    $slug = $argv[1] ?? '';
    $selectedMenuId = (int) ($argv[2] ?? 0);

    $service = new InstitutionService($pdo);

    $data = $service->getInstitution($slug);

    $websiteUrl = $data['organization']['website_url'];

    $candidates = [];
    $selectedPage = null;

    // Search existing navigation recursively.
    function discoverFacultyMenus(
        array $items,
        array &$candidates,
        ?array &$selectedPage,
        int $selectedMenuId
    ): void {

        foreach ($items as $item) {

            $id = (int) ($item['id'] ?? 0);
            $name = $item['name'] ?? '';
            $link = $item['link'] ?? '';

            if (
                filter_var($link, FILTER_VALIDATE_URL) &&
                parse_url($link, PHP_URL_SCHEME) === 'https'
            ) {

                $page = [
                    'menu_id' => $id,
                    'name' => $name,
                    'url' => $link
                ];

                if (preg_match(
                    '/faculty|faculties|teacher|staff|personnel|academic team|academic members|শিক্ষক|কর্মচারী|শিক্ষকমণ্ডলী/iu',
                    $name . ' ' . $link
                )) {
                    $candidates[] = $page;
                }

                if ($id === $selectedMenuId) {
                    $selectedPage = $page;
                }
            }

            if (!empty($item['children'])) {

                discoverFacultyMenus(
                    $item['children'],
                    $candidates,
                    $selectedPage,
                    $selectedMenuId
                );
            }
        }
    }

    discoverFacultyMenus(
        $data['navigation'],
        $candidates,
        $selectedPage,
        $selectedMenuId
    );

    $output = [
        'success' => true,
        'institution' => $data['organization']['name'],
        'website_url' => $websiteUrl,
        'candidate_count' => count($candidates),
        'faculty_pages' => array_slice($candidates, 0, 50)
    ];

    // Inspect a selected faculty page.
    if ($selectedMenuId > 0) {

        if (!$selectedPage) {
            throw new RuntimeException(
                'Selected menu was not found.'
            );
        }

        $normalizeHost = static function (string $url): string {

            return preg_replace(
                '/^www\./',
                '',
                strtolower(
                    parse_url($url, PHP_URL_HOST) ?? ''
                )
            );
        };

        if (
            $normalizeHost($websiteUrl) === '' ||
            $normalizeHost($selectedPage['url']) !==
            $normalizeHost($websiteUrl)
        ) {
            throw new RuntimeException(
                'External faculty page is not supported.'
            );
        }

        $extractor = new WebsiteExtractor();

        $page = $extractor->fetchWebsite(
            $selectedPage['url']
        );

        if (
            $normalizeHost($page['url']) !==
            $normalizeHost($websiteUrl)
        ) {
            throw new RuntimeException(
                'Unexpected external redirect.'
            );
        }

        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        try {

            if (!$dom->loadHTML(
                '<?xml encoding="UTF-8">' . $page['html'],
                LIBXML_NONET
            )) {
                throw new RuntimeException(
                    'Unable to parse faculty page.'
                );
            }

        } finally {

            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($dom);

        $samples = [];

        // Discover possible profile containers.
        $query = "//*[

            not(ancestor::nav) and
            not(ancestor::header) and
            not(ancestor::footer) and

            (
                contains(@class, 'faculty') or
                contains(@class, 'teacher') or
                contains(@class, 'staff') or
                contains(@class, 'profile') or
                contains(@class, 'member') or
                contains(@class, 'person') or
                contains(@class, 'card') or
                self::tr
            )

        ]";

        foreach ($xpath->query($query) as $node) {

            if (!$node instanceof DOMElement) {
                continue;
            }

            $text = trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $node->textContent
                ) ?? ''
            );

            if (mb_strlen($text) < 5) {
                continue;
            }

            $samples[] = [
                'tag' => $node->tagName,
                'class' => $node->getAttribute('class'),
                'text' => mb_substr($text, 0, 300),
                'html_sample' => mb_substr(
                    $dom->saveHTML($node) ?: '',
                    0,
                    2000
                )
            ];

            if (count($samples) >= 10) {
                break;
            }
        }

        $output['inspected_page'] = $page['url'];

        $output['profile_samples'] = $samples;
    }

    echo json_encode(
        $output,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE |
        JSON_THROW_ON_ERROR
    );

} catch (Throwable $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

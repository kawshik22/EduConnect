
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

    $customPageUrl = trim($argv[3] ?? '');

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
    if ($selectedMenuId > 0 || $customPageUrl !== '') {

        if ($customPageUrl !== '') {

            $parts = parse_url($customPageUrl);

            if (
                !filter_var(
                    $customPageUrl,
                    FILTER_VALIDATE_URL
                ) ||
                ($parts['scheme'] ?? '') !== 'https' ||
                isset($parts['user']) ||
                isset($parts['pass']) ||
                isset($parts['port'])
            ) {
                throw new RuntimeException(
                    'Invalid faculty page URL.'
                );
            }

            $selectedPage = [
                'menu_id' => 0,
                'name' => 'Custom Faculty Directory',
                'url' => $customPageUrl
            ];
        }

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


        /* Advanced faculty page inspection */

        $headings = [];
        $profileLinks = [];
        $filters = [];
        $scripts = [];

        // Inspect page headings.
        foreach ($xpath->query('//h1 | //h2 | //h3 | //h4') as $node) {

            $text = trim($node->textContent);

            if ($text !== '') {

                $headings[] = [
                    'tag' => $node->nodeName,
                    'text' => mb_substr($text, 0, 200)
                ];
            }

            if (count($headings) >= 25) {
                break;
            }
        }

        // Inspect possible faculty profile links.
        foreach ($xpath->query('//a[@href]') as $anchor) {

            if (!$anchor instanceof DOMElement) {
                continue;
            }

            $href = $anchor->getAttribute('href');

            $text = trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $anchor->textContent
                ) ?? ''
            );

            if (preg_match(
                '/faculty-profile|faculty-list|teacher|staff|profile|directory/i',
                $href
            )) {

                $profileLinks[] = [
                    'text' => mb_substr($text, 0, 200),
                    'href' => $href,
                    'class' => $anchor->getAttribute('class')
                ];
            }

            if (count($profileLinks) >= 30) {
                break;
            }
        }

        // Inspect dropdown filters.
        foreach ($xpath->query('//select') as $select) {

            if (!$select instanceof DOMElement) {
                continue;
            }

            $options = [];

            foreach ($xpath->query('.//option', $select) as $option) {

                if (!$option instanceof DOMElement) {
                    continue;
                }

                $options[] = [
                    'value' => $option->getAttribute('value'),
                    'text' => trim($option->textContent)
                ];

                if (count($options) >= 20) {
                    break;
                }
            }

            $filters[] = [
                'id' => $select->getAttribute('id'),
                'name' => $select->getAttribute('name'),
                'options' => $options
            ];

            if (count($filters) >= 10) {
                break;
            }
        }

        // Inspect JavaScript references.
        foreach ($xpath->query('//script[@src]') as $script) {

            if ($script instanceof DOMElement) {

                $scripts[] = $script->getAttribute('src');
            }

            if (count($scripts) >= 40) {
                break;
            }
        }

        // Check inline JavaScript for dynamic loading.
        $dynamicHints = [];

        foreach ($xpath->query('//script[not(@src)]') as $script) {

            $code = $script->textContent;

            if (preg_match_all(
                '/.{0,100}(?:ajax|fetch\s*\(|XMLHttpRequest|faculty-list|facultyList|LoadFaculty).{0,150}/i',
                $code,
                $matches
            )) {

                foreach ($matches[0] as $match) {

                    $dynamicHints[] = trim($match);

                    if (count($dynamicHints) >= 15) {
                        break 2;
                    }
                }
            }
        }

        // Inspect the primary page content.
        $mainNode = $xpath->query(
            '//main | //*[@role="main"] | //*[@id="content"]'
        )->item(0);

        $mainText = '';

        if ($mainNode instanceof DOMNode) {

            $mainText = trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $mainNode->textContent
                ) ?? ''
            );
        }

        $output['advanced_inspection'] = [
            'headings' => $headings,
            'profile_links' => $profileLinks,
            'dropdown_filters' => $filters,
            'javascript_files' => $scripts,
            'dynamic_loading_hints' => $dynamicHints,
            'main_content_sample' => mb_substr($mainText, 0, 4000)
        ];


        $individualProfiles = [];

        foreach ($xpath->query('//a[@href]') as $anchor) {

            if (!$anchor instanceof DOMElement) {
                continue;
            }

            $href = $anchor->getAttribute('href');

            if (!preg_match(
                '/faculty-profile|teacher-profile|staff-profile/i',
                $href
            )) {
                continue;
            }

            $container = $anchor->parentNode;

            $individualProfiles[] = [
                'name' => trim($anchor->textContent),
                'profile_url' => $href,

                'parent_class' => $container instanceof DOMElement
                    ? $container->getAttribute('class')
                    : '',

                'html_sample' => mb_substr(
                    $container
                        ? ($dom->saveHTML($container) ?: '')
                        : '',
                    0,
                    3000
                )
            ];

            if (count($individualProfiles) >= 15) {
                break;
            }
        }

        $output['individual_profile_samples'] =
            $individualProfiles;


        /* Detect embedded faculty dataset */

        $datasetInspection = [
            'variable' => 'EmployeeProfileLightList',
            'assignment_found' => false,
            'json_array_found' => false,
            'record_count' => 0,
            'sample_fields' => [],
            'assignments' => []
        ];

        foreach ($xpath->query('//script[not(@src)]') as $script) {

            $code = $script->textContent;

            if (!preg_match_all(
                '/\bEmployeeProfileLightList\s*=\s*(?!=)/',
                $code,
                $matches,
                PREG_OFFSET_CAPTURE
            )) {
                continue;
            }

            $datasetInspection['assignment_found'] = true;

            foreach ($matches[0] as $match) {

                $start = $match[1] + strlen($match[0]);

                $remaining = ltrim(
                    substr($code, $start)
                );

                // Identify the assignment type.
                if (str_starts_with($remaining, 'JSON.parse')) {

                    $datasetInspection['assignments'][] =
                        'JSON.parse expression';

                    continue;
                }

                if (!str_starts_with($remaining, '[')) {

                    $datasetInspection['assignments'][] =
                        'Non-array JavaScript expression';

                    continue;
                }

                $datasetInspection['assignments'][] =
                    'Array expression';

                // Locate the complete array without executing JavaScript.
                $depth = 0;
                $inString = false;
                $escaped = false;
                $json = '';

                $length = strlen($remaining);

                for ($i = 0; $i < $length; $i++) {

                    $char = $remaining[$i];

                    if ($inString) {

                        if ($escaped) {
                            $escaped = false;
                        } elseif ($char === '\\') {
                            $escaped = true;
                        } elseif ($char === '"') {
                            $inString = false;
                        }

                        continue;
                    }

                    if ($char === '"') {

                        $inString = true;
                    } elseif ($char === '[') {

                        $depth++;
                    } elseif ($char === ']') {

                        $depth--;

                        if ($depth === 0) {

                            $json = substr(
                                $remaining,
                                0,
                                $i + 1
                            );

                            break;
                        }
                    }
                }

                if ($json === '') {
                    continue;
                }

                $records = json_decode($json, true);

                if (!is_array($records)) {

                    $datasetInspection['json_error'] =
                        json_last_error_msg();

                    continue;
                }

                $datasetInspection['json_array_found'] = true;

                $datasetInspection['record_count'] =
                    count($records);

                // Inspect field names only.
                foreach (array_slice($records, 0, 3) as $record) {

                    if (!is_array($record)) {
                        continue;
                    }

                    $fields = [];

                    foreach ($record as $key => $value) {

                        $fields[$key] = is_array($value)
                            ? array_keys($value)
                            : gettype($value);
                    }

                    $datasetInspection['sample_fields'][] =
                        $fields;
                }

                if (!empty($records)) {
                    break 2;
                }
            }
        }

        $output['dataset_inspection'] = $datasetInspection;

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

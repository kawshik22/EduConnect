
<?php

require_once __DIR__ . '/WebsiteExtractor.php';

class NoticeExtractor
{
    private WebsiteExtractor $extractor;

    private const MAX_NOTICES = 30;

    private const MAX_NOTICE_PAGES = 2;

    public function __construct()
    {
        $this->extractor = new WebsiteExtractor();
    }

    public function extract(string $websiteUrl): array
    {
        $result = $this->extractor->fetchWebsite(
            $websiteUrl
        );

        $baseUrl = $result['url'];

        $xpath = $this->createXPath(
            $result['html']
        );

        $notices = [];
        $warnings = [];



        // Discover dedicated notice listing pages.
        $noticePages = $this->discoverNoticePages(
            $xpath,
            $baseUrl
        );

        foreach ($noticePages as $pageUrl) {

            if (count($notices) >= self::MAX_NOTICES) {
                break;
            }

            try {

                $page = $this->extractor
                    ->fetchWebsite($pageUrl);

                if (!$this->sameHost(
                    $page['url'],
                    $baseUrl
                )) {
                    continue;
                }

                $pageXPath = $this->createXPath(
                    $page['html']
                );

                $this->collectNotices(
                    $pageXPath,
                    $page['url'],
                    $notices,
                    true
                );
            } catch (RuntimeException $e) {

                $warnings[] = [
                    'url' => $pageUrl,
                    'message' => $e->getMessage()
                ];
            }
        }
        // Use homepage notices as a fallback.
        if (count($notices) < self::MAX_NOTICES) {

            $this->collectNotices(
                $xpath,
                $baseUrl,
                $notices
            );
        }

        return [
            'success' => true,
            'website_url' => $baseUrl,
            'notice_count' => count($notices),
            'notice_pages' => $noticePages,
            'notices' => array_values($notices),
            'warnings' => $warnings
        ];
    }

    private function createXPath(string $html): DOMXPath
    {
        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        try {

            if (!$dom->loadHTML(
                '<?xml encoding="UTF-8">' . $html,
                LIBXML_NONET
            )) {
                throw new RuntimeException(
                    'Unable to parse website HTML.'
                );
            }
        } finally {

            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($dom);
    }

    private function discoverNoticePages(
        DOMXPath $xpath,
        string $baseUrl
    ): array {

        $pages = [];

        $anchors = $xpath->query('//a[@href]');

        foreach ($anchors as $anchor) {

            if (!$anchor instanceof DOMElement) {
                continue;
            }

            $title = $this->normalizeText(
                $anchor->textContent
            );

            $href = $anchor->getAttribute('href');

            $url = $this->resolveUrl(
                $href,
                $baseUrl
            );

            if (
                $url === '' ||
                !$this->sameHost($url, $baseUrl) ||
                $url === $baseUrl
            ) {
                continue;
            }

            if ($this->isPdf($url)) {
                continue;
            }

            $path = rtrim(
                parse_url($url, PHP_URL_PATH) ?? '',
                '/'
            );

            $isListing = preg_match(
                '/^(notices?|notice\s*board|all\s+notices|announcements?|নোটিশ|নোটিশ বোর্ড|বিজ্ঞপ্তি|সকল নোটিশ)$/iu',
                $title
            );

            $isListingPath = preg_match(
                '~/(notices?|notice-board|notice_board|notice-lists?|notice-listing|all-notices|announcements?|circulars?|noticeboard)$~i',
                $path
            );

            if (!$isListing && !$isListingPath) {
                continue;
            }

            $pages[$url] = $url;

            if (count($pages) >= self::MAX_NOTICE_PAGES) {
                break;
            }
        }

        return array_values($pages);
    }

    private function collectNotices(
        DOMXPath $xpath,
        string $baseUrl,
        array &$notices,
        bool $listingPage = false
    ): void {

        $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lower = 'abcdefghijklmnopqrstuvwxyz';

        $query = "
            //a[@href][
                ancestor::*[
                    contains(
                        translate(@class,'$upper','$lower'),
                        'notice'
                    )
                    or contains(
                        translate(@id,'$upper','$lower'),
                        'notice'
                    )
                    or contains(
                        translate(@class,'$upper','$lower'),
                        'announcement'
                    )
                    or contains(
                        translate(@id,'$upper','$lower'),
                        'announcement'
                    )
                ]
            ]
        ";

        if ($listingPage) {

            $query .= "
                | //main//a[@href]
                | //article//a[@href]
                | //*[@role='main']//a[@href]
            ";
        }

        $anchors = $xpath->query($query);

        foreach ($anchors as $anchor) {

            if (!$anchor instanceof DOMElement) {
                continue;
            }

            if (count($notices) >= self::MAX_NOTICES) {
                break;
            }

            $excluded = $xpath->query(
                'ancestor::nav |
                 ancestor::header |
                 ancestor::footer |
                 ancestor::aside',
                $anchor
            );

            if ($excluded->length > 0) {
                continue;
            }

            $title = $this->normalizeText(
                $anchor->textContent
            );

            if (
                mb_strlen($title) < 8 ||
                $this->isGenericTitle($title)
            ) {
                continue;
            }

            $url = $this->resolveUrl(
                $anchor->getAttribute('href'),
                $baseUrl
            );

            if (
                $url === '' ||
                !$this->sameHost($url, $baseUrl) ||
                $url === $baseUrl
            ) {
                continue;
            }

            $path = parse_url(
                $url,
                PHP_URL_PATH
            ) ?? '';

            // Exclude academic program and unrelated pages.
            if (preg_match(
                '~/(faculties|faculty|departments?|programs?|curriculum|courses?|staff|teachers?|gallery|contact|about)(/|$)~i',
                $path
            )) {
                continue;
            }

            // Exclude category and listing pages.
            if (preg_match(
                '~/(category/notices|notices?|notice-board|announcements?|all-notices)/?$~i',
                $path
            )) {
                continue;
            }

            if (preg_match(
                '~\.(jpg|jpeg|png|gif|svg|webp|css|js|zip)$~i',
                $path
            )) {
                continue;
            }

            $pdf = $this->isPdf($url);

            // Identify notice-related information.
            $isRelevant = preg_match(
                '/notice|announcement|circular|convocation|admission|result|examination|exam|schedule|registration|scholarship|holiday|payment|deadline|orientation|postponed|rescheduled|বিজ্ঞপ্তি|নোটিশ|ভর্তি|পরীক্ষা|ফলাফল|সময়সূচি|ছুটি|বৃত্তি/iu',
                $title . ' ' . $url
            );

            // Reject unrelated non-PDF links.
            if (!$pdf && !$isRelevant) {
                continue;
            }

            $publicationDate = null;

            // Extract explicit publication date.
            if (preg_match(
                '/^(\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4})\s+/u',
                $title,
                $matches
            )) {

                $dateText = $matches[1];

                $date = DateTimeImmutable::createFromFormat(
                    '!j M Y',
                    $dateText
                );

                if (!$date) {
                    $date = DateTimeImmutable::createFromFormat(
                        '!j F Y',
                        $dateText
                    );
                }

                $errors = DateTimeImmutable::getLastErrors();

                if (
                    $date &&
                    (
                        $errors === false ||
                        (
                            $errors['warning_count'] === 0 &&
                            $errors['error_count'] === 0
                        )
                    )
                ) {

                    $publicationDate = $date->format('Y-m-d');

                    $title = trim(
                        substr($title, strlen($matches[0]))
                    );
                }
            }

            $title = mb_substr($title, 0, 250);

            $key = hash('sha256', $url);

            if (isset($notices[$key])) {
                continue;
            }

            $description = '';

            // Prefer a dedicated heading inside the notice link.
            $heading = $xpath->query(
                './/h1 | .//h2 | .//h3 | .//h4 | .//h5 | .//h6',
                $anchor
            )->item(0);

            if ($heading instanceof DOMElement) {

                $headingText = $this->normalizeText(
                    $heading->textContent
                );

                if ($headingText !== '') {
                    $title = mb_substr(
                        $headingText,
                        0,
                        250
                    );
                }
            }

            // Extract description separately when available.
            $paragraphs = $xpath->query('.//p', $anchor);

            foreach ($paragraphs as $paragraph) {

                $text = $this->normalizeText(
                    $paragraph->textContent
                );

                if ($text !== '' && $text !== $title) {
                    $description .= $text . ' ';
                }
            }

            $description = mb_substr(
                trim($description),
                0,
                5000
            );

            // Remove trailing interface labels.
            $title = trim(
                preg_replace(
                    '/\s+(Details|Read More|View Details)$/iu',
                    '',
                    $title
                ) ?? $title
            );
            $notices[$key] = [
                'title' => $title,
                'content' => $description,
                'source_url' => $url,
                'file_path' => $pdf ? $url : null,
                'publication_date' => $publicationDate,
                'start_date' => null,
                'end_date' => null
            ];
        }
    }

    private function isGenericTitle(string $title): bool
    {
        return (bool) preg_match(
            '/^(home|notice|notices|notice board|announcements?|all notices|view all|see all|read more|view details|click here|download|next|previous|নোটিশ|নোটিশ বোর্ড|বিজ্ঞপ্তি|সকল নোটিশ|বিস্তারিত|আরও দেখুন)$/iu',
            trim($title)
        );
    }

    private function isPdf(string $url): bool
    {
        return (bool) preg_match(
            '/\.pdf$/i',
            parse_url($url, PHP_URL_PATH) ?? ''
        );
    }

    private function sameHost(
        string $first,
        string $second
    ): bool {

        $host1 = strtolower(
            parse_url($first, PHP_URL_HOST) ?? ''
        );

        $host2 = strtolower(
            parse_url($second, PHP_URL_HOST) ?? ''
        );

        $host1 = preg_replace('/^www\./', '', $host1);
        $host2 = preg_replace('/^www\./', '', $host2);

        return $host1 !== '' && $host1 === $host2;
    }

    private function normalizeText(string $text): string
    {
        return trim(
            preg_replace(
                '/[\s\x{00A0}]+/u',
                ' ',
                $text
            ) ?? ''
        );
    }

    private function resolveUrl(
        string $href,
        string $baseUrl
    ): string {

        $href = trim($href);

        if (
            $href === '' ||
            str_starts_with($href, '#') ||
            preg_match('/[\x00-\x20\x7f]/', $href) ||
            str_contains($href, '\\')
        ) {
            return '';
        }

        $base = parse_url($baseUrl);

        $origin = 'https://' . ($base['host'] ?? '');

        if (str_starts_with($href, '//')) {

            $url = 'https:' . $href;
        } elseif (
            preg_match('/^[a-z][a-z0-9+.-]*:/i', $href)
        ) {

            $url = $href;
        } elseif (str_starts_with($href, '/')) {

            $url = $origin . $href;
        } elseif (str_starts_with($href, '?')) {

            $url = $origin
                . ($base['path'] ?? '/')
                . $href;
        } else {

            $path = $base['path'] ?? '/';

            $directory = str_ends_with($path, '/')
                ? $path
                : dirname($path) . '/';

            $url = $origin
                . '/'
                . ltrim($directory . $href, '/');
        }

        $parts = parse_url($url);

        if (
            !filter_var($url, FILTER_VALIDATE_URL) ||
            ($parts['scheme'] ?? '') !== 'https' ||
            empty($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['port'])
        ) {
            return '';
        }

        return explode('#', $url, 2)[0];
    }
}

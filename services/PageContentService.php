
<?php

require_once __DIR__ . '/WebsiteExtractor.php';
require_once __DIR__ . '/HtmlSanitizer.php';
require_once __DIR__ . '/ContentCleaner.php';

class PageContentService
{
    private WebsiteExtractor $extractor;

    public function __construct()
    {
        $this->extractor = new WebsiteExtractor();
    }

    public function extractPage(
        string $url,
        string $institutionUrl
    ): array {

        $sourceHost = $this->normalizeHost(
            $institutionUrl
        );

        $pageHost = $this->normalizeHost($url);

        if (
            $sourceHost === '' ||
            $sourceHost !== $pageHost
        ) {
            throw new RuntimeException(
                'External institution pages are not supported.'
            );
        }

        // Reuse the existing secure website fetcher.
        $result = $this->extractor->fetchWebsite($url);

        if (
            $this->normalizeHost($result['url'])
            !== $sourceHost
        ) {
            throw new RuntimeException(
                'External website redirect is not supported.'
            );
        }

        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        try {
            $dom->loadHTML(
                '<?xml encoding="UTF-8">' . $result['html'],
                LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($dom);

        $title = trim(
            $xpath->evaluate('string(//h1)')
        );

        if ($title === '') {
            $title = trim(
                $xpath->evaluate('string(//title)')
            );
        }


        $title = trim(
            preg_replace('/\s+/u', ' ', $title) ?? ''
        );
        $removeNodes = $xpath->query(
            '//script | //style | //noscript |
             //iframe | //form | //header |
             //footer | //nav | //aside |
             //button | //svg'
        );

        foreach ($removeNodes as $node) {
            $node->parentNode?->removeChild($node);
        }

        // Find the main content container.
        $queries = [
            '//main',
            '//article',
            '//*[@id="main-content"]',
            '//*[@id="content"]',
            '//*[@role="main"]',
            '//*[contains(
                concat(" ", normalize-space(@class), " "),
                " page-content "
            )]',
            '//*[contains(
                concat(" ", normalize-space(@class), " "),
                " main-content "
            )]'
        ];

        $content = '';
        $htmlContent = '';

        $sanitizer = new HtmlSanitizer();
        $cleaner = new ContentCleaner();

        foreach ($queries as $query) {

            $nodes = $xpath->query($query);

            foreach ($nodes as $node) {

                $cleaner->clean($node);

                $text = $this->extractText(
                    $xpath,
                    $node
                );

                if (mb_strlen($text) >= 100) {

                    $content = $text;

                    $htmlContent = $sanitizer->sanitize($node);

                    break 2;
                }
            }
        }

        if ($content === '') {
            throw new RuntimeException(
                'Relevant page content could not be detected.'
            );
        }

        return [
            'title' => $title ?: 'Institution Information',
            'content' => mb_substr($content, 0, 100000),
            'html_content' => $htmlContent,
            'source_url' => $result['url'],
            'extracted_at' => date('Y-m-d H:i:s')
        ];
    }

    private function extractText(
        DOMXPath $xpath,
        DOMNode $container
    ): string {

        $blocks = $xpath->query(
            './/h1 | .//h2 | .//h3 | .//h4 |
             .//p | .//li | .//tr',
            $container
        );

        $paragraphs = [];

        foreach ($blocks as $block) {

            $text = trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $block->textContent
                ) ?? ''
            );

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }

        return implode(
            "\n\n",
            array_unique($paragraphs)
        );
    }

    private function normalizeHost(string $url): string
    {
        $host = strtolower(
            parse_url($url, PHP_URL_HOST) ?? ''
        );

        return preg_replace('/^www\./', '', $host);
    }
}

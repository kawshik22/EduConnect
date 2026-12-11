
<?php

class ContentCleaner
{
    public function clean(DOMNode $container): void
    {
        $document = $container instanceof DOMDocument
            ? $container
            : $container->ownerDocument;

        if (!$document) {
            return;
        }

        $xpath = new DOMXPath($document);

        $this->removeUnwantedNodes($xpath, $container);
        $this->removeDuplicateHeadings($xpath, $container);
        $this->removeEmptyContainers($xpath, $container);
    }

    private function removeUnwantedNodes(
        DOMXPath $xpath,
        DOMNode $container
    ): void {

        $queries = [
            './/script',
            './/style',
            './/noscript',
            './/iframe',
            './/form',
            './/nav',
            './/header',
            './/footer',
            './/aside',
            './/button',
            './/*[@hidden]',
            './/*[@aria-hidden="true"]',
            './/*[@role="navigation"]'
        ];

        $classes = [
            'breadcrumb',
            'breadcrumbs',
            'breadcrumb-wrapper',
            'page-breadcrumb',
            'sidebar',
            'side-menu',
            'sidebar-menu',
            'social-share',
            'share-buttons',
            'cookie-banner',
            'back-to-top',
            'mobile-menu',
            'desktop-menu',
            'pagination'
        ];

        foreach ($classes as $class) {

            $queries[] =
                './/*[contains(
                    concat(" ", normalize-space(@class), " "),
                    " ' . $class . ' "
                )]';
        }

        $nodes = $xpath->query(
            implode(' | ', $queries),
            $container
        );

        if ($nodes === false) {
            return;
        }

        foreach (iterator_to_array($nodes) as $node) {
            $node->parentNode?->removeChild($node);
        }
    }

    private function removeDuplicateHeadings(
        DOMXPath $xpath,
        DOMNode $container
    ): void {

        $headings = $xpath->query(
            './/h1 | .//h2 | .//h3 |
             .//h4 | .//h5 | .//h6',
            $container
        );

        if ($headings === false) {
            return;
        }

        foreach (iterator_to_array($headings) as $heading) {

            $text = $this->normalizeText(
                $heading->textContent
            );

            $previous = $heading->previousSibling;

            while (
                $previous instanceof DOMText &&
                trim($previous->textContent) === ''
            ) {
                $previous = $previous->previousSibling;
            }

            if (
                $previous instanceof DOMElement &&
                preg_match('/^h[1-6]$/i', $previous->tagName) &&
                $text !== '' &&
                $text === $this->normalizeText(
                    $previous->textContent
                )
            ) {
                $heading->parentNode?->removeChild($heading);
            }
        }
    }

    private function removeEmptyContainers(
        DOMXPath $xpath,
        DOMNode $container
    ): void {

        $nodes = $xpath->query(
            './/div | .//span | .//p | .//section',
            $container
        );

        if ($nodes === false) {
            return;
        }

        $elements = array_reverse(
            iterator_to_array($nodes)
        );

        foreach ($elements as $node) {

            $text = $this->normalizeText(
                $node->textContent
            );

            if ($text !== '') {
                continue;
            }

            $important = $xpath->query(
                './/img | .//table | .//video |
                 .//audio | .//a | .//hr',
                $node
            );

            if (
                $important !== false &&
                $important->length === 0
            ) {
                $node->parentNode?->removeChild($node);
            }
        }
    }

    private function normalizeText(string $text): string
    {
        return mb_strtolower(
            trim(
                preg_replace(
                    '/[\s\x{00A0}]+/u',
                    ' ',
                    $text
                ) ?? ''
            ),
            'UTF-8'
        );
    }
}

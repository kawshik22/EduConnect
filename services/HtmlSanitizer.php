
<?php

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'br', 'hr',
        'strong', 'b', 'em', 'i', 'u',
        'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tfoot',
        'tr', 'th', 'td', 'caption',
        'blockquote', 'div', 'span',
        'sup', 'sub'
    ];

    private const BLOCKED_TAGS = [
        'script', 'style', 'iframe',
        'object', 'embed', 'form',
        'input', 'button', 'textarea',
        'select', 'option', 'svg',
        'math', 'noscript', 'template',
        'header', 'footer', 'nav', 'aside',
        'link', 'meta', 'base'
    ];

    public function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        try {

            $loaded = $dom->loadHTML(
                '<?xml encoding="UTF-8">'
                . '<html><body>'
                . $html
                . '</body></html>',
                LIBXML_NONET
            );

            if (!$loaded) {
                return '';
            }

            $body = $dom
                ->getElementsByTagName('body')
                ->item(0);

            return $body
                ? $this->sanitize($body)
                : '';

        } finally {

            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function sanitize(DOMNode $container): string
    {
        $html = '';

        foreach ($container->childNodes as $node) {
            $html .= $this->renderNode($node);
        }

        return trim($html);
    }

    private function renderNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {

            return htmlspecialchars(
                $node->nodeValue ?? '',
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );
        }

        if (!($node instanceof DOMElement)) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, self::BLOCKED_TAGS, true)) {
            return '';
        }

        if (
            $node->hasAttribute('hidden') ||
            strtolower(
                $node->getAttribute('aria-hidden')
            ) === 'true'
        ) {
            return '';
        }

        $children = '';

        foreach ($node->childNodes as $child) {
            $children .= $this->renderNode($child);
        }

        if (!in_array($tag, self::ALLOWED_TAGS, true)) {
            return $children;
        }

        if (in_array($tag, ['br', 'hr'], true)) {
            return '<' . $tag . '>';
        }

        $attributes = '';

        if (in_array($tag, ['td', 'th'], true)) {

            foreach (
                ['colspan', 'rowspan'] as $attribute
            ) {

                $value = $node->getAttribute($attribute);

                if (
                    ctype_digit($value) &&
                    (int) $value >= 1 &&
                    (int) $value <= 100
                ) {

                    $attributes .= ' '
                        . $attribute
                        . '="'
                        . (int) $value
                        . '"';
                }
            }
        }

        return '<' . $tag . $attributes . '>'
            . $children
            . '</' . $tag . '>';
    }
}

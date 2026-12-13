<?php

class WebsiteExtractor
{
    public function extract(string $url): array
    {
        // Validate the submitted HTTPS URL.
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        if (
            !filter_var($url, FILTER_VALIDATE_URL) ||
            ($parts['scheme'] ?? '') !== 'https' ||
            empty($host) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['port'])
        ) {
            throw new RuntimeException(
                'Please enter a valid HTTPS website URL.'
            );
        }

        // Retrieve website using secure fetching.
        $result = $this->fetchWebsite($url);

        $html = $result['html'];
        $url = $result['url'];
        $host = strtolower(parse_url($url, PHP_URL_HOST));

        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        $dom->loadHTML($html, LIBXML_NONET);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);

        $title = trim(
            $xpath->evaluate('string(//title)')
        );

        $description = trim(
            $xpath->evaluate(
                'string(//meta[@name="description"]/@content)'
            )
        );

        $name = trim(
            $xpath->evaluate(
                'string(//meta[@property="og:site_name"]/@content)'
            )
        );
        // Normalize institution name

        $name = $name ?: $title ?: $host;

        $name = preg_replace(
            '/^(Home|Welcome|Homepage)\s*[|\x{2013}\x{2014}:\-]\s*/iu',
            '',
            $name
        );

        $name = trim($name);
        // Remove promotional suffixes, not arbitrary parts of names.
        $name = preg_replace('/\s*[:|–—]\s*(?:top|best|leading|premier|official website|home\b).*$/iu', '', $name) ?? $name;

        // Extract institution logo

        $logo = '';

        $logoQueries = [
            '//header//img[contains(@class,"logo")]/@data-src',
            '//header//a[contains(@class,"logo") or contains(@class,"brand")]//img/@data-src',
            '//header//a[contains(@class,"logo") or contains(@class,"brand")]//img/@src',
            '//img[contains(@class,"logo")]/@data-src',
            '//img[contains(
        translate(@class,
        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
        "abcdefghijklmnopqrstuvwxyz"),
        "logo"
    )]/@src',

            '//img[contains(
        translate(@alt,
        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
        "abcdefghijklmnopqrstuvwxyz"),
        "logo"
    )]/@src',

            '//img[contains(
        translate(@src,
        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
        "abcdefghijklmnopqrstuvwxyz"),
        "logo"
    )]/@src',

            '//link[@rel="apple-touch-icon"]/@href',
            '//link[@rel="icon"]/@href'
        ];

        foreach ($logoQueries as $query) {

            $value = trim(
                $xpath->evaluate("string(($query)[1])")
            );

            if ($value !== '') {
                $candidate = $this->absoluteUrl($value, $url);
                if ($candidate !== '') {
                    $logo = $candidate;
                    break;
                }
            }
        }




        // Extract homepage banner images.
        $banners = [];

        $bannerQuery = '
            //img[
                ancestor::*[
                    contains(
                        translate(@class,
                        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
                        "abcdefghijklmnopqrstuvwxyz"),
                        "slider"
                    )
                    or contains(
                        translate(@class,
                        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
                        "abcdefghijklmnopqrstuvwxyz"),
                        "carousel"
                    )
                    or contains(
                        translate(@class,
                        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
                        "abcdefghijklmnopqrstuvwxyz"),
                        "banner"
                    )
                    or contains(translate(@class,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"hero")
                ]
            ]
        ';

        $bannerNodes = $xpath->query($bannerQuery);

        foreach ($bannerNodes as $image) {

            if (!$image instanceof DOMElement) {
                continue;
            }

            $src = $image->getAttribute('data-src')
                ?: $image->getAttribute('data-lazy-src')
                ?: $image->getAttribute('data-original')
                ?: $image->getAttribute('src');

            $imageUrl = $this->absoluteUrl($src, $url);
            // Exclude logos, icons and faculty images.
            $imagePath = strtolower(
                parse_url($imageUrl, PHP_URL_PATH) ?? ''
            );

            $excludedKeywords = [
                'logo',
                'icon',
                'favicon',
                '/faculties/',
                'placeholder',
                'avatar'
            ];

            $skipImage = false;

            foreach ($excludedKeywords as $keyword) {
                if (str_contains($imagePath, $keyword)) {
                    $skipImage = true;
                    break;
                }
            }

            if ($skipImage) {
                continue;
            }

            if (
                $imageUrl === '' ||
                $imageUrl === $logo ||
                strlen($imageUrl) > 256 ||
                isset($banners[$imageUrl])
            ) {
                continue;
            }

            $imageName = trim(
                $image->getAttribute('alt')
            );

            if ($imageName === '') {
                $imageName = basename(
                    parse_url($imageUrl, PHP_URL_PATH)
                );
            }

            $banners[$imageUrl] = [
                'name' => mb_substr($imageName, 0, 256),
                'image_url' => $imageUrl
            ];

            if (count($banners) >= 10) {
                break;
            }
        }

        // Inline background images in likely hero/slider containers.
        $backgroundNodes = $xpath->query('//*[@style and (contains(@class,"hero") or contains(@class,"banner") or contains(@class,"slide") or ancestor::*[contains(@class,"slider") or contains(@class,"carousel") or contains(@class,"hero")])]');
        foreach ($backgroundNodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }
            if (count($banners) >= 10) break;
            if (!preg_match('~background(?:-image)?\s*:[^;]*?url\(\s*[\x22\x27]?([^\x22\x27)]+)[\x22\x27]?\s*\)~i', $node->getAttribute('style'), $m)) continue;
            $imageUrl = $this->absoluteUrl(trim($m[1]), $url);
            if ($imageUrl === '' || $imageUrl === $logo || strlen($imageUrl) > 256 || isset($banners[$imageUrl])) continue;
            if (preg_match('~logo|icon|favicon|/faculties/|placeholder|avatar~i', parse_url($imageUrl, PHP_URL_PATH) ?? '')) continue;
            $banners[$imageUrl] = ['name' => mb_substr(basename(parse_url($imageUrl, PHP_URL_PATH) ?? ''), 0, 256), 'image_url' => $imageUrl];
        }
        $banners = array_values($banners);
        // Extract website navigation.
        $navigation = $this->extractNavigation($xpath, $url);


        return [
            'name' => $name ?: $title ?: $host,
            'title' => $title,
            'description' => $description,
            'website_url' => $url,
            'logo' => $logo,
            'banners' => $banners,
            'navigation' => $navigation,
            'quality' => [
                'logo_found' => $logo !== '',
                'banner_count' => count($banners),
                'main_menu_count' => count($navigation),
                'description_found' => $description !== ''
            ]
        ];
    }

    public function fetchWebsite(
        string $url,
        bool $expectJson = false
    ): array {
        $originalHost = preg_replace(
            '/^www\./',
            '',
            strtolower(parse_url($url, PHP_URL_HOST) ?? '')
        );
        for ($attempt = 0; $attempt <= 3; $attempt++) {
            $parts = parse_url($url);
            $host = strtolower($parts['host'] ?? '');
            if (
                $expectJson &&
                preg_replace('/^www\./', '', $host) !== $originalHost
            ) {
                throw new RuntimeException(
                    'External JSON redirect is not allowed.'
                );
            }
            if (
                !filter_var($url, FILTER_VALIDATE_URL) ||
                ($parts['scheme'] ?? '') !== 'https' ||
                !preg_match('/\.(edu\.bd|ac\.bd|edu|ac\.in|edu\.in|ac\.uk)$/D', $host) ||
                isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            ) {
                throw new RuntimeException('Unsupported educational website address.');
            }
            $addresses = gethostbynamel($host);
            if (!$addresses) {
                throw new RuntimeException('Unable to resolve website address.');
            }
            foreach ($addresses as $ip) {
                if (
                    !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ||
                    preg_match('/^(0\.|100\.(6[4-9]|[7-9][0-9]|1[01][0-9]|12[0-7])\.|169\.254\.|192\.(0\.0|0\.2|88\.99)\.|198\.(18|19)\.|198\.51\.100\.|203\.0\.113\.|22[4-9]\.|23[0-9]\.|24[0-9]\.|25[0-5]\.)/', $ip)
                ) {
                    throw new RuntimeException('Unsafe website address.');
                }
            }
            $html = '';
            $maxSize = 5 * 1024 * 1024;
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'EduConnect/1.0',
                CURLOPT_PROXY => '',
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_RESOLVE => [$host . ':443:' . $addresses[0]],
                CURLOPT_WRITEFUNCTION => function ($curl, $chunk) use (&$html, $maxSize) {
                    if (strlen($html) + strlen($chunk) > $maxSize) {
                        return 0;
                    }
                    $html .= $chunk;
                    return strlen($chunk);
                }
            ]);
            $success = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $redirect = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
            $contentType = curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
            curl_close($curl);
            if ($success === false) {
                throw new RuntimeException('Unable to retrieve website content.');
            }
            if (in_array($status, [301, 302, 303, 307, 308], true) && $redirect) {
                $url = $redirect;
                continue;
            }
            if (
                $status !== 200 || trim($html) === '' ||
                !preg_match(
                    $expectJson
                        ? '~^(application/json|text/json|application/[a-z0-9.+-]+\+json)(\s*;|$)~i'
                        : '~^(text/html|application/xhtml\+xml)(\s*;|$)~i',
                    trim($contentType ?? '')
                )
            ) {
                throw new RuntimeException(
                    match ($status) {
                        403 => 'Website access is restricted by its security system.',
                        404 => 'Website page was not found.',
                        429 => 'Too many requests. Please try again later.',
                        503 => 'Website is temporarily unavailable.',
                        default => 'Unable to extract website content. HTTP Status: ' . $status
                    }
                );
            }
            return ['html' => $html, 'url' => $url];
        }
        throw new RuntimeException('Too many website redirects.');
    }

    private function extractNavigation(
        DOMXPath $xpath,
        string $baseUrl
    ): array {
        $queries = [
            '//ul[contains(concat(" ", normalize-space(@class), " "), " menu-1 ")
            or contains(concat(" ", normalize-space(@class), " "), " menu-2 ")]',

            '//header//nav//ul[not(ancestor::ul)]',

            '//ul[contains(@class, "navbar-nav")]',

            '//ul[contains(@class, "main-menu")]',

            '//nav//ul[not(ancestor::ul)]',
            '//ul[contains(@class, "navigation") or contains(@class, "primary-menu") or contains(@class, "menu-list")][not(ancestor::ul)]'
        ];

        foreach ($queries as $query) {

            $lists = $xpath->query($query);
            $menus = [];
            $seen = [];

            foreach ($lists as $list) {

                $items = $this->parseMenuList(
                    $xpath,
                    $list,
                    $baseUrl
                );

                foreach ($items as $item) {

                    $key = strtolower($item['name'])
                        . '|' . $item['link'];

                    if (isset($seen[$key])) {
                        continue;
                    }

                    $seen[$key] = true;

                    $item['order'] = count($menus) + 1;

                    $menus[] = $item;
                }
            }

            if (!empty($menus)) {
                return $menus;
            }
        }

        return [];
    }

    private function parseMenuList(
        DOMXPath $xpath,
        DOMNode $list,
        string $baseUrl,
        int $level = 1
    ): array {

        if ($level > 5) {
            return [];
        }

        $menus = [];
        $seen = [];

        $items = $xpath->query('./li', $list);

        foreach ($items as $item) {

            $anchor = $xpath->query(
                './a',
                $item
            )->item(0);

            $children = [];

            $subLists = $xpath->query(
                './ul | ./div/ul',
                $item
            );

            $childLevel = $anchor instanceof DOMElement
                ? $level + 1
                : $level;

            foreach ($subLists as $subList) {

                $children = array_merge(
                    $children,
                    $this->parseMenuList(
                        $xpath,
                        $subList,
                        $baseUrl,
                        $childLevel
                    )
                );
            }

            // Process wrapper elements in mega menus.
            if (!$anchor instanceof DOMElement) {

                foreach ($children as $child) {

                    $key = strtolower($child['name'])
                        . '|' . $child['link'];

                    if (isset($seen[$key])) {
                        continue;
                    }

                    $seen[$key] = true;

                    $child['order'] = count($menus) + 1;

                    $menus[] = $child;
                }

                continue;
            }

            $name = trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $anchor->textContent
                )
            );

            if ($name === '') {
                continue;
            }

            $href = trim(
                $anchor->getAttribute('href')
            );

            $link = '';

            if (
                $href !== '' &&
                !str_starts_with($href, '#')
            ) {
                $link = $this->absoluteUrl(
                    $href,
                    $baseUrl
                );
            }

            if ($link === '' && empty($children)) {
                continue;
            }

            $key = strtolower($name) . '|' . $link;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;

            foreach ($children as $index => &$child) {
                $child['order'] = $index + 1;
            }

            unset($child);

            $menus[] = [
                'name' => $name,
                'link' => $link,
                'level' => $level,
                'order' => count($menus) + 1,
                'children' => $children
            ];
        }

        return $menus;
    }

    private function absoluteUrl(
        string $path,
        string $baseUrl
    ): string {

        $path = trim($path);

        if ($path === '') {
            return '';
        }

        $base = parse_url($baseUrl);

        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';

        $origin = $scheme . '://' . $host;

        if (str_starts_with($path, '//')) {

            $result = $scheme . ':' . $path;
        } elseif (preg_match('/^[a-z][a-z0-9+.-]*:/i', $path)) {

            $result = $path;
        } elseif (str_starts_with($path, '/')) {

            $result = $origin . $path;
        } else {

            $directory = dirname($base['path'] ?? '/');

            $result = $origin . '/'
                . ltrim(
                    trim($directory, '/') . '/' . $path,
                    '/'
                );
        }

        $parts = parse_url($result);

        if (
            !filter_var($result, FILTER_VALIDATE_URL) ||
            ($parts['scheme'] ?? '') !== 'https' ||
            empty($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['port'])
        ) {
            return '';
        }

        return $result;
    }
}

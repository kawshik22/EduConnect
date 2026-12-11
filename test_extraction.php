
<?php

require_once __DIR__ . '/services/WebsiteExtractor.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $url = $_GET['url'] ?? 'https://www.aiub.edu';

    if (!is_string($url)) {
        throw new RuntimeException('Invalid website URL.');
    }

    $url = trim($url);

    $extractor = new WebsiteExtractor();

    $data = $extractor->extract($url);

    echo json_encode([
        'success' => true,
        'summary' => [
            'institution_name' => $data['name'],
            'website_url' => $data['website_url'],
            'logo_found' => !empty($data['logo']),
            'banner_count' => count($data['banners']),
            'main_menu_count' => count($data['navigation']),
            'description_found' => !empty($data['description'])
        ],
        'extracted_data' => $data
    ], JSON_PRETTY_PRINT |
       JSON_UNESCAPED_UNICODE |
       JSON_UNESCAPED_SLASHES |
       JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

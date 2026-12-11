
<?php

require_once __DIR__ . '/services/PageContentService.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $service = new PageContentService();

    $data = $service->extractPage(
        'https://www.aiub.edu/about/general-information',
        'https://www.aiub.edu'
    );

    echo json_encode([
        'success' => true,
        'title' => $data['title'],
        'source_url' => $data['source_url'],
        'content_length' => mb_strlen($data['content']),
        'content' => $data['content'],
        'extracted_at' => $data['extracted_at']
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

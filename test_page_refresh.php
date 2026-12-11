
<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/services/PageCacheService.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $service = new PageCacheService($pdo);

    $data = $service->getPage(
        '08fa3508bffbbdf2dc2956fc',
        18,
        true
    );

    echo json_encode([
        'success' => true,
        'title' => $data['title'],
        'content_id' => $data['content_id'],
        'cached' => $data['cached'],
        'content_length' => mb_strlen($data['content']),
        'source_url' => $data['source_url'],
        'content' => $data['content']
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

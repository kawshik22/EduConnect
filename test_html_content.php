
<?php

require_once __DIR__ . '/services/PageContentService.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $service = new PageContentService();

    $data = $service->extractPage(
        'https://www.aiub.edu/tuition-fee',
        'https://www.aiub.edu'
    );

    $html = $data['html_content'];

    echo json_encode([
        'success' => true,
        'title' => $data['title'],
        'source_url' => $data['source_url'],
        'plain_text_length' => mb_strlen($data['content']),
        'html_length' => mb_strlen($html),
        'table_count' => substr_count($html, '<table>'),
        'row_count' => substr_count($html, '<tr>'),
        'html_content' => $html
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


<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/PortalService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);

    exit;
}

try {

    $input = json_decode(
        file_get_contents('php://input'),
        true
    );

    $url = $input['website_url']
        ?? $_POST['website_url']
        ?? '';

    if (!is_string($url) || trim($url) === '') {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Please enter a valid website URL.'
        ]);

        exit;
    }

    $portal = new PortalService($pdo);

    $result = $portal->process(trim($url));

    echo json_encode(
        $result,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}


<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/services/PortalService.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $portal = new PortalService($pdo);

    $result = $portal->process(
        'https://www.aiub.edu'
    );

    echo json_encode(
        $result,
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}

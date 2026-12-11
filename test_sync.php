<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/services/WebsiteSyncService.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $syncService = new WebsiteSyncService($pdo);

    $data = [
        'name' => 'American International University-Bangladesh',
        'description' => 'Temporary synchronization test data.'
    ];

    $result = $syncService->sync(1, $data);

    echo json_encode(
        $result,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
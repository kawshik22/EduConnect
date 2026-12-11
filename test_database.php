
<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/services/DatabaseService.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $databaseName = 'org_' . substr(
        hash('sha256', 'educonnect-schema-test'),
        0,
        24
    );

    $databaseService = new DatabaseService($pdo);

    $databaseService->createDatabase($databaseName);

    $stmt = $pdo->prepare("
        SELECT TABLE_NAME
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = ?
        AND TABLE_TYPE = 'BASE TABLE'
        ORDER BY TABLE_NAME
    ");

    $stmt->execute([$databaseName]);

    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'success' => count($tables) === 21,
        'message' => count($tables) === 21
            ? 'Database and all tables created successfully.'
            : 'Unexpected table count.',
        'database_name' => $databaseName,
        'total_tables' => count($tables),
        'tables' => $tables
    ], JSON_PRETTY_PRINT);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}

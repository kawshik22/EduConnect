
<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/services/OrganizationService.php';
require_once __DIR__ . '/services/DatabaseService.php';
require_once __DIR__ . '/services/WebsiteExtractor.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $url = 'https://www.aiub.edu';

    $extractor = new WebsiteExtractor();

    $websiteData = $extractor->extract($url);

    $organizationService = new OrganizationService($pdo);

    $organization = $organizationService->register(
        $url,
        $websiteData
    );

    $databaseService = new DatabaseService($pdo);

    $databaseService->createDatabase(
        $organization['database_name']
    );

    echo json_encode([
        'success' => true,
        'message' => 'Master registration and database creation successful.',
        'data' => $organization
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}

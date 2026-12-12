
<?php

require_once __DIR__ . '/DatabaseService.php';
require_once __DIR__ . '/OrganizationService.php';
require_once __DIR__ . '/WebsiteExtractor.php';
require_once __DIR__ . '/WebsiteSyncService.php';
require_once __DIR__ . '/NoticeExtractor.php';

class PortalService
{
    private DatabaseService $databaseService;
    private OrganizationService $organizationService;
    private WebsiteExtractor $websiteExtractor;
    private WebsiteSyncService $websiteSyncService;
    private NoticeExtractor $noticeExtractor;

    public function __construct(PDO $pdo)
    {
        $this->databaseService = new DatabaseService($pdo);
        $this->organizationService = new OrganizationService($pdo);
        $this->websiteExtractor = new WebsiteExtractor();
        $this->websiteSyncService = new WebsiteSyncService($pdo);
        $this->noticeExtractor = new NoticeExtractor();
    }

    public function process(string $url): array
    {
        $url = trim($url);

        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException(
                "Invalid website URL."
            );
        }

        // Extract institution information.
        $websiteData = $this->websiteExtractor->extract($url);

        // Extract institution notices.
        try {

            $noticeData = $this->noticeExtractor->extract(
                $websiteData['website_url'] ?? $url
            );

            $websiteData['notices'] =
                $noticeData['notices'] ?? [];

            $websiteData['notice_warnings'] =
                $noticeData['warnings'] ?? [];

            if (empty($websiteData['notices'])) {
                $websiteData['notice_warnings'][] = [
                    'message' => 'No notices could be extracted.'
                ];
            }
        } catch (RuntimeException $e) {

            $websiteData['notices'] = [];

            $websiteData['notice_warnings'] = [
                [
                    'message' => $e->getMessage()
                ]
            ];
        }

        // Register institution in master database.
        $organization = $this->organizationService->register(
            $url,
            $websiteData
        );

        // Create individual database and 21 tables.
        $this->databaseService->createDatabase(
            $organization['database_name']
        );

        // Synchronize website information.
        $syncResult = $this->websiteSyncService->sync(
            (int) $organization['id'],
            $websiteData
        );

        return [
            'success' => true,
            'organization_id' => (int) $organization['id'],
            'school_id' => $organization['school_id'],
            'name' => $organization['name'],
            'slug' => $organization['slug'],
            'website_url' => $url,
            'database_name' => $organization['database_name'],
            'website_data' => $websiteData,
            'synchronization' => $syncResult
        ];
    }
}


<?php

require_once __DIR__ . '/PageContentService.php';

class PageCacheService
{
    private PDO $pdo;
    private PageContentService $pageService;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pageService = new PageContentService();
    }

    public function getPage(
        string $slug,
        int $menuId,
        bool $forceRefresh = false
    ): array {

        if (
            !preg_match('/^[a-f0-9]{24}$/D', $slug) ||
            $menuId <= 0
        ) {
            throw new RuntimeException(
                'Invalid institution or menu.'
            );
        }

        // Find the registered institution.
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM educonnect_master.school_info
            WHERE school_id = ?
            AND status = 1
            LIMIT 1
        ");

        $stmt->execute([$slug]);

        $institution = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$institution) {
            throw new RuntimeException(
                'Institution not found.'
            );
        }

        $db = $institution['dbname'];

        if (!preg_match('/^org_[a-f0-9]{24}$/D', $db)) {
            throw new RuntimeException(
                'Invalid institution database.'
            );
        }

        // Retrieve institution metadata.
        $stmt = $this->pdo->prepare("
            SELECT _content
            FROM `$db`.`_web_single_page_content`
            WHERE _title = ?
            AND _menu_id = 0
            AND _status = 'I'
            LIMIT 1
        ");

        $stmt->execute([
            '__institution_metadata__'
        ]);

        $metadata = json_decode(
            $stmt->fetchColumn() ?: '{}',
            true
        );

        $institutionUrl = $metadata['website_url'] ?? '';

        if (empty($institutionUrl)) {
            throw new RuntimeException(
                'Institution website URL not found.'
            );
        }

        // Retrieve selected public menu.
        $stmt = $this->pdo->prepare("
            SELECT
                menu_id,
                CONVERT(menu_name USING utf8mb4) AS name,
                menu_link,
                content_id
            FROM `$db`.`_web_menu_info`
            WHERE menu_id = ?
            AND type = 0
            AND valid = 1
            AND active_flag = 'A'
            AND show_in_menu = 'Y'
            LIMIT 1
        ");

        $stmt->execute([$menuId]);

        $menu = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$menu) {
            throw new RuntimeException(
                'Menu not found.'
            );
        }

        $sourceUrl = $menu['menu_link'];

        if (
            !filter_var($sourceUrl, FILTER_VALIDATE_URL) ||
            parse_url($sourceUrl, PHP_URL_SCHEME) !== 'https'
        ) {
            throw new RuntimeException(
                'This menu has no supported page URL.'
            );
        }

        // Check previously cached content.
        $cached = $this->findCachedPage($db, $menuId);

        if ($cached && !$forceRefresh) {
            return [
                'success' => true,
                'title' => $cached['_title'],
                'content' => $cached['_content'],
                'source_url' => $sourceUrl,
                'content_id' => (int) $cached['_id'],
                'cached' => true
            ];
        }

        // Extract content before starting a transaction.
        $page = $this->pageService->extractPage(
            $sourceUrl,
            $institutionUrl
        );

        $title = mb_substr(
            trim($menu['name']),
            0,
            255
        );

        $this->pdo->beginTransaction();

        try {

            // Lock the menu to prevent duplicate cache inserts.
            $stmt = $this->pdo->prepare("
                SELECT menu_id
                FROM `$db`.`_web_menu_info`
                WHERE menu_id = ?
                AND menu_link = ?
                AND type = 0
                AND valid = 1
                AND active_flag = 'A'
                AND show_in_menu = 'Y'
                FOR UPDATE
            ");

            $stmt->execute([$menuId, $sourceUrl]);

            if (!$stmt->fetchColumn()) {
                throw new RuntimeException(
                    'Menu changed during extraction.'
                );
            }

            // Recheck cache after obtaining the lock.
            $cached = $this->findCachedPage(
                $db,
                $menuId,
                true
            );


            if ($cached && $forceRefresh) {

                $contentId = (int) $cached['_id'];
                $content = $page['html_content'];

                if (trim($content) === '') {
                    throw new RuntimeException(
                        'Refreshed page content is empty.'
                    );
                }

                $stmt = $this->pdo->prepare("
        UPDATE `$db`.`_web_single_page_content`
        SET
            _title = ?,
            _content = ?,
            _page_type = 'HTML',
            _status = 'A',
            _last_update = NOW()
        WHERE _id = ?
        AND _menu_id = ?
    ");

                $stmt->execute([
                    $title,
                    $content,
                    $contentId,
                    $menuId
                ]);

                $fromCache = false;
            } elseif ($cached) {

                $contentId = (int) $cached['_id'];
                $title = $cached['_title'];
                $content = $cached['_content'];
                $fromCache = true;
            } else {


                $content = $page['html_content'];

                if (trim($content) === '') {
                    throw new RuntimeException(
                        'Structured page content is empty.'
                    );
                }
                $fromCache = false;

                $stmt = $this->pdo->prepare("
                    INSERT INTO
                    `$db`.`_web_single_page_content`
                    (
                        _title,
                        _content,
                        _page_type,
                        _menu_id,
                        _status,
                        _entry_date,
                        _last_update
                    )
                    VALUES (?, ?, 'HTML', ?, 'A', NOW(), NOW())
                ");

                $stmt->execute([
                    $title,
                    $content,
                    $menuId
                ]);

                $contentId = (int)
                $this->pdo->lastInsertId();
            }

            // Link menu with stored page content.
            $stmt = $this->pdo->prepare("
                UPDATE `$db`.`_web_menu_info`
                SET content_id = ?,
                    _last_update = NOW()
                WHERE menu_id = ?
            ");

            $stmt->execute([
                $contentId,
                $menuId
            ]);

            $this->pdo->commit();

            return [
                'success' => true,
                'title' => $title,
                'content' => $content,
                'source_url' => $sourceUrl,
                'content_id' => $contentId,
                'cached' => $fromCache
            ];
        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    private function findCachedPage(
        string $db,
        int $menuId,
        bool $lock = false
    ): ?array {

        $sql = "
            SELECT _id, _title, _content
            FROM `$db`.`_web_single_page_content`
            WHERE _menu_id = ?
            AND _status = 'A'
            AND _page_type = 'HTML'
            AND _content IS NOT NULL
            AND _content <> ''
            ORDER BY _id DESC
            LIMIT 1
        ";

        if ($lock) {
            $sql .= " FOR UPDATE";
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([$menuId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

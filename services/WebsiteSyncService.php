
<?php

class WebsiteSyncService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function sync(int $organizationId, array $data): array
    {
        try {

            $this->pdo->beginTransaction();

            // Retrieve institution from master database.
            $stmt = $this->pdo->prepare("
                SELECT *
                FROM educonnect_master.school_info
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$organizationId]);

            $organization = $stmt->fetch();

            if (!$organization) {
                throw new RuntimeException(
                    "Institution not found."
                );
            }

            $db = $organization['dbname'];

            if (!preg_match('/^org_[a-f0-9]{24}$/D', $db)) {
                throw new RuntimeException(
                    "Invalid institution database."
                );
            }

            $name = mb_substr(
                $data['name'] ?? $organization['school_full_name'],
                0,
                100
            );

            $description = $data['description'] ?? '';
            $websiteUrl = $data['website_url'] ?? '';
            $logo = $data['logo'] ?? '';

            // Prepare institution metadata.
            $metadata = json_encode([
                'name' => $name,
                'description' => $description,
                'website_url' => $websiteUrl,
                'logo' => $logo
            ], JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES |
                JSON_THROW_ON_ERROR);

            // Save internal institution metadata.
            $this->savePage(
                $db,
                '__institution_metadata__',
                $metadata,
                'I'
            );

            // Save public About page.
            if (trim($description) !== '') {

                $this->savePage(
                    $db,
                    'About the Institution',
                    $description,
                    'A'
                );
            }

            // Synchronize website banners.
            $bannerCount = $this->syncBanners(
                $db,
                $data['banners'] ?? []
            );

            // Synchronize website navigation.
            $navigationCount = $this->syncNavigation(
                $db,
                $data['navigation'] ?? []
            );

            // Synchronize website notices.
            $noticeCount = $this->syncNotices(
                $db,
                $data['notices'] ?? [],
                $websiteUrl
            );
            // Activate institution in master database.
            $stmt = $this->pdo->prepare("
                UPDATE educonnect_master.school_info
                SET school_full_name = ?,
                    status = 1,
                    _last_update = NOW()
                WHERE id = ?
            ");

            $stmt->execute([
                $name,
                $organizationId
            ]);

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => 'Website synchronized successfully.',
                'organization_id' => $organizationId,
                'database_name' => $db,
                'name' => $name,
                'website_url' => $websiteUrl,
                'logo' => $logo,
                'banner_count' => $bannerCount,
                'navigation_count' => $navigationCount,
                'notice_count' => $noticeCount
            ];
        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    private function syncBanners(
        string $db,
        array $banners
    ): int {
        $count = 0;
        $processed = [];

        foreach ($banners as $banner) {

            $name = trim($banner['name'] ?? '');
            $imageUrl = trim($banner['image_url'] ?? '');

            // Validate image URL.
            if (
                !filter_var($imageUrl, FILTER_VALIDATE_URL) ||
                strtolower(parse_url($imageUrl, PHP_URL_SCHEME)) !== 'https' ||
                strlen($imageUrl) > 256 ||
                isset($processed[$imageUrl])
            ) {
                continue;
            }

            $parts = parse_url($imageUrl);

            if (
                isset($parts['user']) ||
                isset($parts['pass'])
            ) {
                continue;
            }

            $name = mb_substr($name, 0, 256);

            // Check existing banner.
            $stmt = $this->pdo->prepare("
                SELECT _id
                FROM `$db`.`_web_banner_event`
                WHERE _img_path = ?
                AND _type = 'B'
                LIMIT 1
            ");

            $stmt->execute([$imageUrl]);

            $existing = $stmt->fetch();

            if ($existing) {

                // Update existing banner.
                $stmt = $this->pdo->prepare("
                    UPDATE `$db`.`_web_banner_event`
                    SET _img_name = ?,
                        _status = 'A',
                        _last_update = NOW()
                    WHERE _id = ?
                ");

                $stmt->execute([
                    $name,
                    $existing['_id']
                ]);
            } else {

                // Insert new banner.
                $stmt = $this->pdo->prepare("
                    INSERT INTO `$db`.`_web_banner_event`
                    (
                        _img_name,
                        _img_path,
                        _img_thumbnail,
                        _type,
                        _status,
                        _entry_date,
                        _last_update
                    )
                    VALUES (?, ?, NULL, 'B', 'A', NOW(), NOW())
                ");

                $stmt->execute([
                    $name,
                    $imageUrl
                ]);
            }

            $processed[$imageUrl] = true;
            $count++;
        }

        return $count;
    }

    private function syncNavigation(
        string $db,
        array $navigation,
        ?int $parentId = null,
        int $level = 1
    ): int {
        $count = 0;
        $order = 0;
        $processed = [];

        if ($level > 10) {
            return 0;
        }

        foreach ($navigation as $menu) {

            if (!is_array($menu)) {
                continue;
            }

            $name = trim($menu['name'] ?? '');
            $link = trim($menu['link'] ?? '');
            $children = $menu['children'] ?? [];

            if ($name === '') {
                continue;
            }

            if (!is_array($children)) {
                $children = [];
            }

            if ($link === '' || $link === '#') {
                $link = '#';
            } else {
                $parts = parse_url($link);

                if (
                    !filter_var($link, FILTER_VALIDATE_URL) ||
                    strtolower($parts['scheme'] ?? '') !== 'https' ||
                    isset($parts['user']) ||
                    isset($parts['pass']) ||
                    strlen($link) > 765
                ) {
                    continue;
                }
            }

            $key = $name . '|' . $link;

            if (isset($processed[$key])) {
                continue;
            }

            $processed[$key] = true;
            $order++;

            $hasChildren = !empty($children) ? 1 : 0;

            // Check existing menu.
            $stmt = $this->pdo->prepare("
            SELECT menu_id
            FROM `$db`.`_web_menu_info`
            WHERE menu_name = ?
            AND menu_link = ?
            AND parent_id <=> ?
            ORDER BY menu_id ASC
            LIMIT 1
        ");

            $stmt->execute([
                $name,
                $link,
                $parentId
            ]);

            $existing = $stmt->fetch();

            if ($existing) {

                $menuId = (int) $existing['menu_id'];

                $stmt = $this->pdo->prepare("
                UPDATE `$db`.`_web_menu_info`
                SET menu_order = ?,
                    menu_order_no = ?,
                    menu_level = ?,
                    sub_container = ?,
                    valid = 1,
                    show_in_menu = 'Y',
                    active_flag = 'A',
                    _last_update = NOW()
                WHERE menu_id = ?
            ");

                $stmt->execute([
                    $order,
                    $order,
                    $level,
                    $hasChildren,
                    $menuId
                ]);
            } else {

                $stmt = $this->pdo->prepare("
                INSERT INTO `$db`.`_web_menu_info`
                (
                    menu_name,
                    parent_id,
                    menu_link,
                    menu_order,
                    menu_order_no,
                    menu_level,
                    type,
                    valid,
                    sub_container,
                    show_in_menu,
                    active_flag,
                    content_id,
                    _entry_date,
                    _last_update
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?,
                    0, 1, ?, 'Y', 'A', 0,
                    NOW(), NOW()
                )
            ");

                $stmt->execute([
                    $name,
                    $parentId,
                    $link,
                    $order,
                    $order,
                    $level,
                    $hasChildren
                ]);

                $menuId = (int) $this->pdo->lastInsertId();
            }

            $count++;

            // Synchronize submenu items.
            if ($hasChildren) {
                $count += $this->syncNavigation(
                    $db,
                    $children,
                    $menuId,
                    $level + 1
                );
            }
        }

        return $count;
    }

    private function syncNotices(
        string $db,
        array $notices,
        string $websiteUrl
    ): int {

        if (empty($notices)) {
            return 0;
        }

        $count = 0;
        $processed = [];
        $existingNotices = [];

        $institutionHost = preg_replace(
            '/^www\./',
            '',
            strtolower(
                parse_url($websiteUrl, PHP_URL_HOST) ?? ''
            )
        );

        // Retrieve previously imported notices.
        $stmt = $this->pdo->query("
        SELECT _id, _content
        FROM `$db`.`_web_notice_board`
    ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

            $metadata = json_decode(
                $row['_content'] ?? '',
                true
            );

            if (
                is_array($metadata) &&
                ($metadata['imported_by'] ?? '') === 'EduConnect' &&
                !empty($metadata['source_url'])
            ) {
                $existingNotices[$metadata['source_url']] =
                    (int) $row['_id'];
            }
        }

        foreach ($notices as $notice) {

            if (!is_array($notice)) {
                continue;
            }

            $title = trim($notice['title'] ?? '');
            $description = trim($notice['content'] ?? '');
            $sourceUrl = trim($notice['source_url'] ?? '');
            $filePath = $notice['file_path'] ?? null;
            $publicationDate = $notice['publication_date'] ?? null;

            $parts = parse_url($sourceUrl);

            $sourceHost = preg_replace(
                '/^www\./',
                '',
                strtolower($parts['host'] ?? '')
            );

            // Validate notice information.
            if (
                $title === '' ||
                !filter_var($sourceUrl, FILTER_VALIDATE_URL) ||
                ($parts['scheme'] ?? '') !== 'https' ||
                isset($parts['user']) ||
                isset($parts['pass']) ||
                isset($parts['port']) ||
                $institutionHost === '' ||
                $sourceHost !== $institutionHost ||
                isset($processed[$sourceUrl])
            ) {
                continue;
            }

            $title = mb_substr($title, 0, 250);

            // Validate PDF attachment URL.
            if (
                $filePath !== $sourceUrl ||
                mb_strlen($sourceUrl) > 250 ||
                !preg_match(
                    '/\.pdf$/i',
                    $parts['path'] ?? ''
                )
            ) {
                $filePath = null;
            }

            // Validate publication date.
            if ($publicationDate !== null) {

                $date = DateTimeImmutable::createFromFormat(
                    '!Y-m-d',
                    $publicationDate
                );

                if (
                    !$date ||
                    $date->format('Y-m-d') !== $publicationDate
                ) {
                    $publicationDate = null;
                }
            }

            // Preserve metadata without changing database schema.
            $content = json_encode(
                [
                    'imported_by' => 'EduConnect',
                    'description' => $description,
                    'source_url' => $sourceUrl,
                    'publication_date' => $publicationDate
                ],
                JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES |
                    JSON_THROW_ON_ERROR
            );

            if (isset($existingNotices[$sourceUrl])) {

                // Update previously imported notice.
                $stmt = $this->pdo->prepare("
                UPDATE `$db`.`_web_notice_board`
                SET _title = ?,
                    _content = ?,
                    _file_path = ?,
                    _last_update = NOW()
                WHERE _id = ?
            ");

                $stmt->execute([
                    $title,
                    $content,
                    $filePath,
                    $existingNotices[$sourceUrl]
                ]);
            } else {

                // Insert new notice.
                $stmt = $this->pdo->prepare("
                INSERT INTO `$db`.`_web_notice_board`
                (
                    _title,
                    _content,
                    _file_path,
                    _file_path_thumbnail,
                    _status,
                    _start_date,
                    _end_date,
                    _entry_date,
                    _last_update
                )
                VALUES (
                    ?, ?, ?, NULL, 'A',
                    NULL, NULL, NOW(), NOW()
                )
            ");

                $stmt->execute([
                    $title,
                    $content,
                    $filePath
                ]);

                $existingNotices[$sourceUrl] =
                    (int) $this->pdo->lastInsertId();
            }

            $processed[$sourceUrl] = true;
            $count++;
        }

        return $count;
    }
    private function savePage(
        string $db,
        string $title,
        string $content,
        string $status
    ): void {
        // Check whether the record already exists.
        $stmt = $this->pdo->prepare("
            SELECT _id
            FROM `$db`.`_web_single_page_content`
            WHERE _title = ?
            AND _menu_id = 0
            ORDER BY _id ASC
            LIMIT 1
        ");

        $stmt->execute([$title]);

        $existing = $stmt->fetch();

        if ($existing) {

            $stmt = $this->pdo->prepare("
                UPDATE `$db`.`_web_single_page_content`
                SET _content = ?,
                    _status = ?,
                    _last_update = NOW()
                WHERE _id = ?
            ");

            $stmt->execute([
                $content,
                $status,
                $existing['_id']
            ]);
        } else {

            $stmt = $this->pdo->prepare("
                INSERT INTO `$db`.`_web_single_page_content`
                (
                    _title,
                    _content,
                    _page_type,
                    _menu_id,
                    _status,
                    _entry_date,
                    _last_update
                )
                VALUES (?, ?, 'HT', 0, ?, NOW(), NOW())
            ");

            $stmt->execute([
                $title,
                $content,
                $status
            ]);
        }
    }
}

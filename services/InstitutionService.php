
<?php

class InstitutionService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getInstitution(string $slug): array
    {
        // Retrieve institution from master database.
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM educonnect_master.school_info
            WHERE school_id = ?
            AND status = 1
            LIMIT 1
        ");

        $stmt->execute([$slug]);

        $school = $stmt->fetch();

        if (!$school) {
            throw new RuntimeException(
                'Institution not found.'
            );
        }

        $db = $school['dbname'];

        if (!preg_match('/^org_[a-f0-9]{24}$/D', $db)) {
            throw new RuntimeException(
                'Invalid institution database.'
            );
        }

        // Retrieve internal institution metadata.
        $stmt = $this->pdo->prepare("
            SELECT _content
            FROM `$db`.`_web_single_page_content`
            WHERE _title = ?
            AND _status = 'I'
            LIMIT 1
        ");

        $stmt->execute([
            '__institution_metadata__'
        ]);

        $record = $stmt->fetch();

        $metadata = $record
            ? json_decode(
                $record['_content'],
                true,
                512,
                JSON_THROW_ON_ERROR
            )
            : [];

        // Retrieve public About content.
        $stmt = $this->pdo->prepare("
            SELECT _content
            FROM `$db`.`_web_single_page_content`
            WHERE _title = ?
            AND _status = 'A'
            LIMIT 1
        ");

        $stmt->execute([
            'About the Institution'
        ]);

        $about = $stmt->fetch();

        // Retrieve active banner images.
        $stmt = $this->pdo->query(
            "
            SELECT
                _id,
                _img_name AS name,
                _img_path AS image_url
            FROM `$db`.`_web_banner_event`
            WHERE _type = 'B'
            AND _status = 'A'
            ORDER BY _id ASC
            LIMIT 10"
        );

        $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Retrieve public navigation menus.
        $stmt = $this->pdo->query("
    SELECT
        menu_id,
        CONVERT(menu_name USING utf8mb4) AS name,
        parent_id,
        menu_link AS link,
        menu_level,
        menu_order
    FROM `$db`.`_web_menu_info`
    WHERE type = 0
AND valid = 1
AND active_flag = 'A'
AND show_in_menu = 'Y'
ORDER BY menu_order ASC, menu_id ASC
");

        $menuRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Build hierarchical navigation.
        $navigation = $this->buildNavigation($menuRows);

        // Prepare data for the existing frontend.
        $organization = [
            'id' => $school['id'],
            'name' => $school['school_full_name'],
            'short_name' => $school['school_short_name'],
            'slug' => $school['school_id'],
            'database_name' => $db,
            'website_url' => $metadata['website_url'] ?? '',
            'logo' => $metadata['logo'] ?? '',
            'description' => $metadata['description'] ?? '',
            'address' => $school['address'] ?? '',
            'email' => '',
            'phone' => '',
            'status' => 'active'
        ];

        $info = [
            'name' => $school['school_full_name'],
            'logo' => $metadata['logo'] ?? '',
            'website_url' => $metadata['website_url'] ?? '',
            'description' => $about['_content']
                ?? $metadata['description']
                ?? '',
            'address' => $school['address'] ?? '',
            'email' => '',
            'phone' => ''
        ];

        return [
            'organization' => $organization,
            'info' => $info,
            'banners' => $banners,
            'notices' => $this->getNotices($db),
            'faculty' => [],
            'gallery' => [],
            'navigation' => $navigation
        ];
    }


    private function getNotices(string $db): array
    {
        if (!preg_match('/^org_[a-f0-9]{24}$/D', $db)) {
            throw new RuntimeException(
                'Invalid institution database.'
            );
        }

        $stmt = $this->pdo->query("
        SELECT
            _id,
            _title,
            _content,
            _file_path,
            _entry_date
        FROM `$db`.`_web_notice_board`
        WHERE _status = 'A'
        AND (_start_date IS NULL OR _start_date <= NOW())
        AND (_end_date IS NULL OR _end_date >= NOW())
        ORDER BY _entry_date DESC, _id ASC
        LIMIT 30
    ");

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $notices = [];

        foreach ($rows as $row) {

            $metadata = json_decode(
                $row['_content'] ?? '',
                true
            );

            $imported = is_array($metadata)
                && ($metadata['imported_by'] ?? '') === 'EduConnect';

            $notices[] = [
                'id' => (int) $row['_id'],

                'title' => $row['_title'] ?? '',

                'content' => $imported
                    ? ($metadata['description'] ?? '')
                    : ($row['_content'] ?? ''),

                'source_url' => $imported
                    ? ($metadata['source_url'] ?? '')
                    : '',

                'file_path' => $row['_file_path'] ?? '',

                'publication_date' => $imported
                    ? ($metadata['publication_date'] ?? null)
                    : null
            ];
        }

        usort($notices, static function ($a, $b) {
            return strcmp(
                $b['publication_date'] ?? '',
                $a['publication_date'] ?? ''
            );
        });

        return $notices;
    }

    private function buildNavigation(
        array $rows,
        int $parentId = 0,
        array $visited = []
    ): array {
        $tree = [];

        foreach ($rows as $row) {

            $id = (int) $row['menu_id'];

            $currentParent = (int) (
                $row['parent_id'] ?? 0
            );

            if (
                $currentParent !== $parentId ||
                isset($visited[$id])
            ) {
                continue;
            }

            $branchVisited = $visited;
            $branchVisited[$id] = true;

            $tree[] = [
                'id' => $id,
                'name' => $row['name'],
                'link' => $row['link'] ?? '',
                'level' => (int) $row['menu_level'],
                'order' => (int) $row['menu_order'],
                'children' => $this->buildNavigation(
                    $rows,
                    $id,
                    $branchVisited
                )
            ];
        }

        return $tree;
    }
}

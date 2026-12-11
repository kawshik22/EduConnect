
<?php

class OrganizationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function register(
        string $url,
        array $websiteData = []
    ): array {
        $url = trim($url);

        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException(
                "Invalid website URL."
            );
        }

        $parts = parse_url($url);

        if (
            empty($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass'])
        ) {
            throw new InvalidArgumentException(
                "Invalid website address."
            );
        }

        $host = strtolower($parts['host']);
        $domain = preg_replace('/^www\./', '', $host);

        $schoolId = substr(
            hash('sha256', $domain),
            0,
            24
        );

        $databaseName = 'org_' . $schoolId;

        $fullName = $websiteData['name']
            ?? strtoupper($domain);

        $shortName = $websiteData['short_name']
            ?? strtoupper(explode('.', $domain)[0]);

        $address = $websiteData['address'] ?? null;

        $fullName = mb_substr($fullName, 0, 100);
        $shortName = mb_substr($shortName, 0, 25);

        if ($address !== null) {
            $address = mb_substr($address, 0, 200);
        }

        // Check whether the institution already exists.
        $stmt = $this->pdo->prepare("
            SELECT id, school_id, dbname
            FROM educonnect_master.school_info
            WHERE school_id = ?
            LIMIT 1
        ");

        $stmt->execute([$schoolId]);

        $existing = $stmt->fetch();

        if ($existing) {

            $id = (int) $existing['id'];

            $stmt = $this->pdo->prepare("
                UPDATE educonnect_master.school_info
                SET school_full_name = ?,
                    school_short_name = ?,
                    address = COALESCE(?, address),
                    _last_update = NOW()
                WHERE id = ?
            ");

            $stmt->execute([
                $fullName,
                $shortName,
                $address,
                $id
            ]);

            $databaseName = $existing['dbname'];
        } else {

            $stmt = $this->pdo->prepare("
                INSERT INTO educonnect_master.school_info
                (
                    school_id,
                    address,
                    dbname,
                    school_full_name,
                    school_short_name,
                    status,
                    _entry_date,
                    _last_update
                )
                VALUES (?, ?, ?, ?, ?, 0, NOW(), NOW())
            ");

            $stmt->execute([
                $schoolId,
                $address,
                $databaseName,
                $fullName,
                $shortName
            ]);

            $id = (int) $this->pdo->lastInsertId();
        }

        return [
            'id' => $id,
            'school_id' => $schoolId,
            'name' => $fullName,
            'short_name' => $shortName,
            'slug' => $schoolId,
            'website_url' => $url,
            'database_name' => $databaseName
        ];
    }
}

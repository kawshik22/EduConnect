
<?php

class DatabaseService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function createDatabase(string $databaseName): void
    {
        if (!preg_match('/^org_[a-f0-9]{24}$/D', $databaseName)) {
            throw new InvalidArgumentException(
                "Invalid database name."
            );
        }

        $schemaPath = __DIR__ . '/../database/individual_schema.sql';

        if (!is_readable($schemaPath)) {
            throw new RuntimeException(
                "Individual schema file not found or unreadable."
            );
        }

        $schema = file_get_contents($schemaPath);

        if ($schema === false || trim($schema) === '') {
            throw new RuntimeException(
                "Individual schema file is empty."
            );
        }

        $originalDatabase = $this->pdo
            ->query("SELECT DATABASE()")
            ->fetchColumn();

        $this->pdo->exec("
            CREATE DATABASE IF NOT EXISTS `$databaseName`
            CHARACTER SET utf8mb4
            COLLATE utf8mb4_unicode_ci
        ");

        try {

            $this->pdo->exec("USE `$databaseName`");

            $this->createTables($schema);
        } finally {

            if ($originalDatabase) {
                $originalDatabase = str_replace(
                    '`',
                    '``',
                    $originalDatabase
                );

                $this->pdo->exec(
                    "USE `$originalDatabase`"
                );
            }
        }
    }


    private function createTables(string $schema): void
    {
        // Remove UTF-8 BOM if present.
        $schema = preg_replace('/^\xEF\xBB\xBF/', '', $schema);

        // Remove standalone SQL comments.
        $schema = preg_replace(
            '/^[ \t]*--[^\r\n]*/m',
            '',
            $schema
        );

        $schema = trim($schema);

        // Split CREATE TABLE statements.
        $queries = preg_split(
            '/;\s*(?=CREATE\s+TABLE\b|$)/i',
            $schema
        );

        foreach ($queries as $query) {

            $query = trim($query);

            if ($query === '') {
                continue;
            }

            if (!preg_match(
                '/^CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+/i',
                $query
            )) {
                throw new RuntimeException(
                    "Unexpected SQL statement: " .
                        substr($query, 0, 150)
                );
            }

            $this->pdo->exec($query);
        }
    }
}

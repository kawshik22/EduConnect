<?php

require_once __DIR__ . '/config/db.php';

$stmt = $pdo->query("
    SELECT
        id,
        school_full_name AS name,
        school_short_name AS short_name,
        school_id AS slug,
        dbname AS database_name,
        CASE
            WHEN status = 1 THEN 'active'
            ELSE 'pending'
        END AS status
    FROM educonnect_master.school_info
    ORDER BY id DESC
");

$organizations = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($organizations as &$org) {

    $org['website_url'] = '';

    $db = $org['database_name'];

    if (!preg_match('/^org_[a-f0-9]{24}$/D', $db)) {
        continue;
    }

    try {

        $metadataStmt = $pdo->prepare("
            SELECT _content
            FROM `$db`.`_web_single_page_content`
            WHERE _title = ?
            AND _status = 'I'
            LIMIT 1
        ");

        $metadataStmt->execute([
            '__institution_metadata__'
        ]);

        $record = $metadataStmt->fetch();

        if ($record) {

            $metadata = json_decode(
                $record['_content'],
                true
            );

            $org['website_url'] =
                $metadata['website_url'] ?? '';
        }
    } catch (Throwable $e) {

        error_log($e->getMessage());
    }
}

unset($org);

require_once __DIR__ . '/includes/header.php';

?>


<main class="main-content">

    <div class="content-grid">

        <div class="primary-content">

            <section class="panel" id="connect">

                <h2 class="panel-heading">
                    Connect an Institution
                </h2>

                <div class="panel-body">

                    <p>
                        Enter the official website URL of
                        a school, college or university.
                    </p>

                    <form id="websiteForm">

                        <label for="website_url">
                            Institution Website URL
                        </label>

                        <div class="input-group">

                            <input
                                type="text"
                                id="website_url"
                                name="website_url"
                                placeholder="https://www.aiub.edu"
                                required>

                            <button type="submit">
                                Connect Website
                            </button>

                        </div>

                        <div id="responseMessage"
                            aria-live="polite"></div>

                    </form>

                </div>

            </section>

            <section class="panel" id="institutions">

                <h2 class="panel-heading">
                    Registered Institutions
                </h2>

                <div class="panel-body">

                    <?php if (empty($organizations)): ?>

                        <p>No institutions registered yet.</p>

                    <?php else: ?>

                        <?php foreach ($organizations as $org): ?>

                            <article class="institution-item">

                                <h3>
                                    <?= htmlspecialchars(
                                        $org['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </h3>

                                <p>
                                    <?= htmlspecialchars(
                                        $org['website_url'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </p>

                                <span class="institution-status">
                                    Status:
                                    <?= htmlspecialchars(
                                        $org['status'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                                <?php if ($org['status'] === 'active'): ?>

                                    <a class="view-institution"
                                        href="/educonnect/institution.php?slug=<?= rawurlencode($org['slug']) ?>">

                                        View Institution &rarr;

                                    </a>

                                <?php endif; ?>

                            </article>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </section>

            <section class="panel" id="about">

                <h2 class="panel-heading">
                    About EduConnect
                </h2>

                <div class="panel-body">

                    <p>
                        EduConnect provides a centralized
                        platform for registering and managing
                        educational institution websites.
                    </p>

                </div>

            </section>

        </div>

        <aside class="sidebar">

            <section class="panel">

                <h2 class="panel-heading">
                    Quick Links
                </h2>

                <div class="sidebar-links">

                    <a href="#connect">
                        Connect Institution
                    </a>

                    <a href="#institutions">
                        Registered Institutions
                    </a>

                    <a href="#about">
                        About the Portal
                    </a>

                </div>

            </section>

            <section class="panel">

                <h2 class="panel-heading">
                    Portal Statistics
                </h2>

                <div class="panel-body statistics">

                    <strong>
                        <?= count($organizations) ?>
                    </strong>

                    <p>Registered Institutions</p>

                </div>

            </section>

        </aside>

    </div>

</main>

<?php

require_once __DIR__ . '/includes/footer.php';

?>
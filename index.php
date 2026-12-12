
<?php

require_once __DIR__ . '/config/db.php';

function homeEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function homeImageUrl(mixed $value): string
{
    $url = trim((string) $value);
    $parts = parse_url($url);

    if (
        !filter_var($url, FILTER_VALIDATE_URL) ||
        strtolower($parts['scheme'] ?? '') !== 'https' ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        isset($parts['port'])
    ) {
        return '';
    }

    return $url;
}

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
    $org['logo'] = '';
    $org['banner'] = '';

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

        $record = $metadataStmt->fetch(PDO::FETCH_ASSOC);

        if ($record) {

            $metadata = json_decode(
                $record['_content'],
                true
            );

            $org['website_url'] =
                $metadata['website_url'] ?? '';

            $org['logo'] = homeImageUrl(
                $metadata['logo'] ?? ''
            );
        }

        $bannerStmt = $pdo->query("
            SELECT _img_path
            FROM `$db`.`_web_banner_event`
            WHERE _type = 'B'
            AND _status = 'A'
            ORDER BY _id ASC
            LIMIT 1
        ");

        $org['banner'] = homeImageUrl(
            $bannerStmt->fetchColumn() ?: ''
        );

    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

unset($org);

$totalInstitutions = count($organizations);

$activeInstitutions = count(
    array_filter(
        $organizations,
        fn($org) => $org['status'] === 'active'
    )
);

$pendingInstitutions =
    $totalInstitutions - $activeInstitutions;

$featuredInstitutions = array_slice(
    array_values(
        array_filter(
            $organizations,
            fn($org) =>
                $org['status'] === 'active' &&
                !empty($org['banner'])
        )
    ),
    0,
    4
);

require_once __DIR__ . '/includes/header.php';

?>

<!-- HERO SECTION -->

<section class="home-hero">

    <div class="hero-decoration"></div>

    <div class="container hero-inner">

        <div class="hero-content">

            <div class="hero-eyebrow">
                <span class="live-dot"></span>
                ONE PLATFORM. MULTIPLE INSTITUTIONS.
            </div>

            <h1>
                Connecting Education.
                <span>Empowering Institutions.</span>
            </h1>

            <p>
                A centralized digital platform for schools,
                colleges and universities in Bangladesh.
                Connect institutional websites and discover
                information through a unified portal.
            </p>

            <div class="hero-actions">

                <a href="#connect" class="btn btn-light">
                    Connect an Institution &rarr;
                </a>

                <a href="#institutions"
                   class="btn btn-outline">
                    Explore Institutions
                </a>

            </div>

        </div>

        <div class="hero-visual">

            <div class="orbit orbit-one"></div>
            <div class="orbit orbit-two"></div>

            <div class="hero-logo-card">
                <img
                    src="/educonnect/assets/images/educonnect-logo.svg"
                    alt="EduConnect educational platform">
            </div>

            <div class="floating-label floating-top">
                Schools &amp; Colleges
            </div>

            <div class="floating-label floating-bottom">
                Connected Universities
            </div>

        </div>

    </div>

    <svg class="hero-wave"
         viewBox="0 0 1440 70"
         preserveAspectRatio="none"
         aria-hidden="true">

        <path
            d="M0,40 C300,90 500,0 800,35
               C1100,70 1250,10 1440,30
               L1440,70 L0,70 Z"
            fill="#f3f7f5"/>

    </svg>

</section>

<main class="container home-main">

    <div class="home-grid">

        <div class="main-column">

            <!-- CONNECT WEBSITE -->

            <section class="home-card reveal" id="connect">

                <div class="section-heading">

                    <div class="section-icon">&#128279;</div>

                    <div>
                        <span class="eyebrow">GET STARTED</span>
                        <h2>Connect an Institution</h2>
                    </div>

                </div>

                <p class="section-description">
                    Enter the official website URL of a
                    school, college or university.
                </p>

                <form id="websiteForm">

                    <label for="website_url">
                        Institution Website URL
                    </label>

                    <div class="connect-input-group">

                        <input
                            type="text"
                            id="website_url"
                            name="website_url"
                            placeholder="https://www.aiub.edu"
                            autocomplete="url"
                            required>

                        <button type="submit">
                            Connect Website
                        </button>

                    </div>

                    <div id="responseMessage"
                         aria-live="polite"></div>

                </form>

                <div class="form-note">
                    Public website information only.
                    HTTPS educational websites are supported.
                </div>

            </section>

            <!-- REGISTERED INSTITUTIONS -->

            <section class="home-card reveal" id="institutions">

                <div class="section-heading">

                    <div class="section-icon">&#127963;</div>

                    <div>
                        <span class="eyebrow">INSTITUTION DIRECTORY</span>
                        <h2>Registered Institutions</h2>
                    </div>

                    <span class="count-label">
                        <?= $totalInstitutions ?> Registered
                    </span>

                </div>

                <input
                    type="search"
                    id="institutionSearch"
                    class="institution-search"
                    aria-label="Search institutions"
                    placeholder="Search by institution name...">

                <div class="institution-grid"
                     id="institutionGrid">

                    <?php if (empty($organizations)): ?>

                        <p>No institutions registered yet.</p>

                    <?php else: ?>

                        <?php foreach ($organizations as $org): ?>

                            <article class="directory-card"
                                data-name="<?= homeEscape(
                                    $org['name'] . ' ' .
                                    $org['short_name']
                                ) ?>">

                                <div class="directory-top">

                                    <div class="directory-logo">

                                        <?php if ($org['logo']): ?>

                                            <img
                                                src="<?= homeEscape($org['logo']) ?>"
                                                alt=""
                                                loading="lazy"
                                                referrerpolicy="no-referrer">

                                        <?php else: ?>

                                            <span>&#127891;</span>

                                        <?php endif; ?>

                                    </div>

                                    <span class="status-label <?= $org['status'] === 'active' ? 'is-active' : 'is-pending' ?>">

                                        <?= homeEscape(
                                            ucfirst($org['status'])
                                        ) ?>

                                    </span>

                                </div>

                                <h3>
                                    <?= homeEscape($org['name']) ?>
                                </h3>

                                <p class="directory-url">
                                    <?= homeEscape(
                                        parse_url(
                                            $org['website_url'],
                                            PHP_URL_HOST
                                        ) ?: 'Institution portal'
                                    ) ?>
                                </p>

                                <?php if ($org['status'] === 'active'): ?>

                                    <a class="directory-link"
                                       href="/educonnect/institution.php?slug=<?= rawurlencode($org['slug']) ?>">

                                        View Institution &rarr;

                                    </a>

                                <?php endif; ?>

                            </article>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

                <p id="searchEmpty" hidden>
                    No matching institutions found.
                </p>

            </section>

            <!-- FEATURED INSTITUTIONS -->

            <?php if (!empty($featuredInstitutions)): ?>

                <section class="home-card reveal">

                    <div class="section-heading">

                        <div class="section-icon">&#9733;</div>

                        <div>
                            <span class="eyebrow">DISCOVER</span>
                            <h2>Featured Institutions</h2>
                        </div>

                    </div>

                    <div class="featured-grid">

                        <?php foreach ($featuredInstitutions as $org): ?>

                            <a class="featured-card"
                               href="/educonnect/institution.php?slug=<?= rawurlencode($org['slug']) ?>">

                                <img
                                    src="<?= homeEscape($org['banner']) ?>"
                                    alt=""
                                    loading="lazy"
                                    referrerpolicy="no-referrer">

                                <div class="featured-overlay">

                                    <h3>
                                        <?= homeEscape($org['name']) ?>
                                    </h3>

                                    <span>Explore Portal &rarr;</span>

                                </div>

                            </a>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>

        </div>

        <!-- RIGHT SIDEBAR -->

        <aside class="home-sidebar">

            <section class="side-card reveal">

                <h2 class="side-heading">Quick Access</h2>

                <div class="quick-links">

                    <a href="#connect">
                        <span>&#128279;</span>
                        Connect Institution
                        <b>&rsaquo;</b>
                    </a>

                    <a href="#institutions">
                        <span>&#127963;</span>
                        Registered Institutions
                        <b>&rsaquo;</b>
                    </a>

                    <a href="#how-it-works">
                        <span>&#9881;</span>
                        How It Works
                        <b>&rsaquo;</b>
                    </a>

                    <a href="#about">
                        <span>&#9432;</span>
                        About the Portal
                        <b>&rsaquo;</b>
                    </a>

                </div>

            </section>

            <section class="side-card reveal">

                <h2 class="side-heading">Portal Statistics</h2>

                <div class="statistics-grid">

                    <div class="stat-box">

                        <span class="stat-icon">&#127963;</span>

                        <strong class="counter"
                                data-target="<?= $totalInstitutions ?>">
                            <?= $totalInstitutions ?>
                        </strong>

                        <small>Registered Institutions</small>

                    </div>

                    <div class="stat-box">

                        <span class="stat-icon">&#10003;</span>

                        <strong class="counter"
                                data-target="<?= $activeInstitutions ?>">
                            <?= $activeInstitutions ?>
                        </strong>

                        <small>Active Portals</small>

                    </div>

                    <div class="stat-box">

                        <span class="stat-icon">&#9719;</span>

                        <strong class="counter"
                                data-target="<?= $pendingInstitutions ?>">
                            <?= $pendingInstitutions ?>
                        </strong>

                        <small>Pending Institutions</small>

                    </div>

                    <div class="stat-box">

                        <span class="stat-icon">&#127891;</span>

                        <strong>3</strong>

                        <small>Target Institution Types</small>

                    </div>

                </div>

            </section>

            <section class="side-card sidebar-info reveal">

                <span class="eyebrow">EDUCONNECT</span>

                <h3>One unified platform.</h3>

                <p>
                    Schools, colleges and universities,
                    connected through a common digital
                    infrastructure.
                </p>

                <a href="#about">Learn More &rarr;</a>

            </section>

        </aside>

    </div>

    <!-- HOW IT WORKS -->

    <section class="wide-section reveal" id="how-it-works">

        <div class="center-heading">

            <span class="eyebrow">SIMPLE &amp; EFFICIENT</span>

            <h2>How EduConnect Works</h2>

            <p>From an existing website to a unified institutional portal.</p>

        </div>

        <div class="process-grid">

            <article class="process-card">
                <span class="step-number">01</span>
                <div class="process-icon">&#128279;</div>
                <h3>Submit Website URL</h3>
                <p>Enter the institution's official educational website address.</p>
            </article>

            <article class="process-card">
                <span class="step-number">02</span>
                <div class="process-icon">&#9881;</div>
                <h3>Extract &amp; Register</h3>
                <p>Retrieve available public information and register the institution.</p>
            </article>

            <article class="process-card">
                <span class="step-number">03</span>
                <div class="process-icon">&#127891;</div>
                <h3>Explore the Portal</h3>
                <p>Access institution-specific information through a shared website template.</p>
            </article>

        </div>

    </section>

    <!-- ABOUT -->

    <section class="wide-section reveal" id="about">

        <div class="center-heading">

            <span class="eyebrow">BUILT FOR EDUCATION</span>

            <h2>Why EduConnect?</h2>

            <p>A structured approach to educational website integration.</p>

        </div>

        <div class="benefit-grid">

            <article class="benefit-card">
                <span>&#127760;</span>
                <h3>Centralized Access</h3>
                <p>Explore connected institutions from one platform.</p>
            </article>

            <article class="benefit-card">
                <span>&#9638;</span>
                <h3>Standardized Design</h3>
                <p>A consistent institutional website layout.</p>
            </article>

            <article class="benefit-card">
                <span>&#9881;</span>
                <h3>Dynamic Integration</h3>
                <p>Extract and synchronize available website information.</p>
            </article>

            <article class="benefit-card">
                <span>&#128451;</span>
                <h3>Separate Databases</h3>
                <p>Dedicated data storage for registered institutions.</p>
            </article>

        </div>

    </section>

    <section class="bottom-cta reveal">

        <div>
            <h2>Connect Your Institution Today</h2>
            <p>Be part of a unified educational information platform.</p>
        </div>

        <a href="#connect" class="btn btn-light">
            Connect Website &rarr;
        </a>

    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

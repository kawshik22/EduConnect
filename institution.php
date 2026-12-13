<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/services/InstitutionService.php';
require_once __DIR__ . '/services/PageCacheService.php';
require_once __DIR__ . '/services/HtmlSanitizer.php';

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function renderNavigation(
    array $items,
    string $slug
): void {

    foreach ($items as $item) {

        $id = (int) ($item['id'] ?? 0);
        $name = trim($item['name'] ?? '');
        $link = trim($item['link'] ?? '');
        $children = $item['children'] ?? [];

        if ($name === '') {
            continue;
        }

        $validLink = $id > 0
            && filter_var($link, FILTER_VALIDATE_URL)
            && parse_url($link, PHP_URL_SCHEME) === 'https'
            && parse_url($link, PHP_URL_USER) === null
            && parse_url($link, PHP_URL_PASS) === null;

        $internalLink = 'institution.php?slug='
            . rawurlencode($slug)
            . '&menu=' . $id;

        echo '<li class="nav-item">';

        if (!empty($children)) {

            echo '<details class="nav-dropdown">';
            echo '<summary>';
            echo e($name);
            echo '<span class="nav-arrow"></span>';
            echo '</summary>';

            echo '<ul class="dropdown-menu">';

            if ($validLink) {

                echo '<li class="nav-item">';
                echo '<a href="' . e($internalLink) . '">';
                echo 'Overview';
                echo '</a></li>';
            }

            renderNavigation($children, $slug);

            echo '</ul>';
            echo '</details>';
        } elseif ($validLink) {

            echo '<a href="' . e($internalLink) . '">';
            echo e($name);
            echo '</a>';
        } else {

            echo '<span class="nav-label">';
            echo e($name);
            echo '</span>';
        }

        echo '</li>';
    }
}

$slug = $_GET['slug'] ?? '';

if (!is_string($slug) || trim($slug) === '') {
    http_response_code(400);
    exit('Invalid institution address.');
}

try {
    $service = new InstitutionService($pdo);
    $data = $service->getInstitution($slug);

    $organization = $data['organization'];
    $info = $data['info'];
    $notices = $data['notices'];
    $faculty = $data['faculty'];
    $gallery = $data['gallery'];
    $banners = $data['banners'] ?? [];
    $navigation = $data['navigation'] ?? [];

    /* Avoid duplicate template navigation items. */

    $navigation = array_values(array_filter(
        $navigation,
        static function (array $item): bool {

            $menuName = mb_strtolower(
                trim($item['name'] ?? ''),
                'UTF-8'
            );

            // Preserve items containing submenus.
            if (!empty($item['children'])) {
                return true;
            }

            // The template already provides Home.
            return !in_array(
                $menuName,
                ['home', 'homepage', 'হোম', 'প্রচ্ছদ'],
                true
            );
        }
    ));

    $hasSourceContact = false;

    foreach ($navigation as $item) {

        $menuName = mb_strtolower(
            trim($item['name'] ?? ''),
            'UTF-8'
        );

        if (in_array(
            $menuName,
            ['contact', 'contact us', 'যোগাযোগ'],
            true
        )) {
            $hasSourceContact = true;
            break;
        }
    }


    $banners = array_values(array_filter(
        $banners,
        static function ($banner) {
            $url = $banner['image_url'] ?? '';

            return filter_var($url, FILTER_VALIDATE_URL)
                && parse_url($url, PHP_URL_SCHEME) === 'https';
        }
    ));

    $name = $info['name'] ?? $organization['name'];
    $name = trim(
        preg_replace('/^[\s:|–—-]+/u', '', $name)
            ?? $name
    );

    $page = null;
    $pageError = null;

    $menuId = filter_input(
        INPUT_GET,
        'menu',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (isset($_GET['menu'])) {

        if (!$menuId) {

            $pageError = 'Invalid page address.';
        } else {

            try {

                $pageCache = new PageCacheService($pdo);

                $page = $pageCache->getPage(
                    $slug,
                    $menuId
                );
            } catch (Throwable $pageException) {

                error_log($pageException->getMessage());

                $pageError =
                    'This page is currently unavailable.';
            }
        }
    }
} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(404);
    exit('Institution unavailable.');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title><?= e($name) ?></title>

    <link rel="stylesheet"
        href="/educonnect/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="stylesheet"
        href="/educonnect/assets/css/portal-theme.css?v=<?= filemtime(__DIR__ . '/assets/css/portal-theme.css') ?>">
</head>

<body>

    <div class="site-wrapper">

        <div class="top-bar">
            <span>Educational Institution Portal</span>
            <span>Powered by EduConnect</span>
        </div>

        <header class="site-header">


            <?php
            $logo = $info['logo'] ?? $organization['logo'] ?? '';

            $validLogo = filter_var($logo, FILTER_VALIDATE_URL)
                && parse_url($logo, PHP_URL_SCHEME) === 'https';
            ?>

            <?php if ($validLogo): ?>

                <div class="institution-logo <?=
                                                $slug === 'cea215fd03fa27b4e0a909f0'
                                                    ? 'logo-on-dark'
                                                    : ''
                                                ?>">
                    <img
                        src="<?= e($logo) ?>"
                        alt="<?= e($name) ?> Logo"
                        referrerpolicy="no-referrer">
                </div>

            <?php else: ?>

                <div class="brand-logo">
                    <?= e(strtoupper(substr($name, 0, 1))) ?>
                </div>

            <?php endif; ?>


            <div class="brand-text">
                <h1><?= e($name) ?></h1>
                <p>Institution Information Portal</p>
            </div>
        </header>

        <nav class="main-nav dynamic-nav"
            aria-label="Institution navigation">

            <button type="button"
                class="mobile-menu-toggle"
                aria-controls="institutionMenu"
                aria-expanded="false">

                &#9776; Menu

            </button>

            <ul class="nav-list" id="institutionMenu">

                <li class="nav-item">
                    <a href="institution.php?slug=<?= e($slug) ?>">
                        Home
                    </a>
                </li>

                <?php if (!empty($navigation)): ?>

                    <?php renderNavigation($navigation, $slug); ?>

                <?php else: ?>

                    <li class="nav-item">
                        <a href="#about">About Us</a>
                    </li>

                    <li class="nav-item">
                        <a href="#notices">Notices</a>
                    </li>

                    <li class="nav-item">
                        <a href="#faculty">Faculty</a>
                    </li>

                    <li class="nav-item">
                        <a href="#gallery">Gallery</a>
                    </li>

                <?php endif; ?>

                <?php if (!$hasSourceContact): ?>

                    <li class="nav-item">
                        <a href="#contact">Contact</a>
                    </li>

                <?php endif; ?>

                <li class="nav-item">
                    <a href="/educonnect/">EduConnect</a>
                </li>

            </ul>

        </nav>

        <div class="announcement latest-notice-bar">

            <?php if (!empty($notices)): ?>

                <span class="latest-notice-label">
                    LATEST NOTICE
                </span>

                <a class="latest-notice-text"
                    href="institution.php?slug=<?= rawurlencode($slug) ?>#notices">

                    <?= e($notices[0]['title'] ?? '') ?>

                </a>

                <a class="all-notices-link"
                    href="institution.php?slug=<?= rawurlencode($slug) ?>#notices">

                    View All &rarr;

                </a>

            <?php else: ?>

                <span class="latest-notice-label">
                    WELCOME
                </span>

                <span class="latest-notice-text">
                    Welcome to <?= e($name) ?>
                </span>

            <?php endif; ?>

        </div>

        <main class="main-content">

            <?php if (isset($_GET['menu'])): ?>

                <section class="internal-page">

                    <div class="page-breadcrumb">
                        <a href="institution.php?slug=<?= e($slug) ?>">
                            Home
                        </a>
                        / <?= e($page['title'] ?? 'Page') ?>
                    </div>

                    <?php if ($page !== null): ?>

                        <h2 class="internal-page-title">
                            <?= e($page['title']) ?>
                        </h2>

                        <div class="internal-page-body structured-content">
                            <?php
                            $sanitizer = new HtmlSanitizer();

                            echo $sanitizer->sanitizeHtml(
                                $page['content']
                            );
                            ?>
                        </div>

                        <div class="page-source">

                            <strong>Source:</strong>

                            <?php if (
                                filter_var(
                                    $page['source_url'],
                                    FILTER_VALIDATE_URL
                                )
                                && parse_url(
                                    $page['source_url'],
                                    PHP_URL_SCHEME
                                ) === 'https'
                            ): ?>

                                <a href="<?= e($page['source_url']) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer">

                                    Official Institution Website

                                </a>

                            <?php endif; ?>

                        </div>

                    <?php else: ?>

                        <h2>Page unavailable</h2>

                        <p><?= e($pageError) ?></p>

                        <a href="institution.php?slug=<?= e($slug) ?>">
                            Return to Home
                        </a>

                    <?php endif; ?>

                </section>

            <?php else: ?>


                <div class="content-grid">

                    <div class="primary-content">

                        <?php if (!empty($banners)): ?>

                            <section class="banner-slider"
                                id="bannerSlider"
                                aria-label="Institution banners">

                                <div class="banner-slides">

                                    <?php foreach ($banners as $index => $banner): ?>

                                        <div class="banner-slide <?= $index === 0 ? 'active' : '' ?>">

                                            <img
                                                src="<?= e($banner['image_url']) ?>"
                                                alt="<?= e($banner['name'] ?? $name) ?>"
                                                referrerpolicy="no-referrer">

                                            <div class="banner-caption">
                                                <?= e($banner['name'] ?? $name) ?>
                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                                <?php if (count($banners) > 1): ?>

                                    <button type="button"
                                        class="slider-prev"
                                        aria-label="Previous slide">
                                        &#10094;
                                    </button>

                                    <button type="button"
                                        class="slider-next"
                                        aria-label="Next slide">
                                        &#10095;
                                    </button>

                                    <div class="slider-dots">

                                        <?php foreach ($banners as $index => $banner): ?>

                                            <button type="button"
                                                class="slider-dot <?= $index === 0 ? 'active' : '' ?>"
                                                data-index="<?= $index ?>"
                                                aria-label="Slide <?= $index + 1 ?>">
                                            </button>

                                        <?php endforeach; ?>

                                    </div>

                                <?php endif; ?>

                            </section>

                        <?php else: ?>

                            <section class="institution-banner">
                                <h2><?= e($name) ?></h2>
                                <p>Welcome to our institution information portal</p>
                            </section>

                        <?php endif; ?>

                        <section class="panel" id="about">

                            <h2 class="panel-heading">
                                About the Institution
                            </h2>

                            <div class="panel-body">

                                <p>
                                    <?= e(
                                        $info['description']
                                            ?? 'Information not available.'
                                    ) ?>
                                </p>

                            </div>

                        </section>

                        <section class="panel" id="notices">

                            <h2 class="panel-heading">
                                Notice Board
                            </h2>

                            <div class="panel-body">

                                <?php if (empty($notices)): ?>

                                    <p>No notices available.</p>

                                <?php else: ?>


                                    <?php foreach ($notices as $notice): ?>

                                        <?php
                                        $noticeDate = null;

                                        $rawDate = $notice['publication_date'] ?? '';

                                        if (is_string($rawDate) && $rawDate !== '') {

                                            $parsedDate = DateTimeImmutable::createFromFormat(
                                                '!Y-m-d',
                                                $rawDate
                                            );

                                            if (
                                                $parsedDate &&
                                                $parsedDate->format('Y-m-d') === $rawDate
                                            ) {
                                                $noticeDate = $parsedDate;
                                            }
                                        }

                                        $noticeUrl = '';
                                        $isPdf = false;

                                        foreach (
                                            [
                                                $notice['file_path'] ?? '',
                                                $notice['source_url'] ?? ''
                                            ] as $candidateUrl
                                        ) {

                                            $parts = parse_url($candidateUrl);

                                            if (
                                                filter_var($candidateUrl, FILTER_VALIDATE_URL) &&
                                                ($parts['scheme'] ?? '') === 'https' &&
                                                !isset($parts['user']) &&
                                                !isset($parts['pass']) &&
                                                !isset($parts['port'])
                                            ) {
                                                $noticeUrl = $candidateUrl;

                                                $isPdf = (bool) preg_match(
                                                    '/\.pdf$/i',
                                                    $parts['path'] ?? ''
                                                );

                                                break;
                                            }
                                        }
                                        ?>

                                        <article class="notice-card">

                                            <div class="notice-calendar">

                                                <?php if ($noticeDate): ?>

                                                    <strong><?= e($noticeDate->format('d')) ?></strong>

                                                    <span><?= e(strtoupper($noticeDate->format('M'))) ?></span>

                                                    <small><?= e($noticeDate->format('Y')) ?></small>

                                                <?php else: ?>

                                                    <span>&#128196;</span>
                                                    <small>No date</small>

                                                <?php endif; ?>

                                            </div>

                                            <div class="notice-card-content">

                                                <h3>
                                                    <?= e($notice['title']) ?>
                                                </h3>

                                                <?php if (!empty($notice['content'])): ?>

                                                    <p>
                                                        <?= e(mb_strimwidth(
                                                            strip_tags(html_entity_decode(
                                                                $notice['content'],
                                                                ENT_QUOTES | ENT_HTML5,
                                                                'UTF-8'
                                                            )),
                                                            0,
                                                            220,
                                                            '...'
                                                        )) ?>
                                                    </p>

                                                <?php endif; ?>

                                                <?php if ($noticeUrl !== ''): ?>

                                                    <a class="notice-action"
                                                        href="<?= e($noticeUrl) ?>"
                                                        target="_blank"
                                                        rel="noopener noreferrer">

                                                        <?= $isPdf
                                                            ? 'View PDF Notice'
                                                            : 'View Original Notice' ?>

                                                        &rarr;

                                                    </a>

                                                <?php endif; ?>

                                            </div>

                                        </article>

                                    <?php endforeach; ?>


                                <?php endif; ?>

                            </div>

                        </section>

                        <section class="panel" id="faculty">

                            <h2 class="panel-heading">
                                Faculty Members
                            </h2>

                            <div class="panel-body">

                                <?php if (empty($faculty)): ?>

                                    <p>Faculty information not available.</p>

                                <?php else: ?>

                                    <?php foreach ($faculty as $member): ?>

                                        <div class="institution-item">

                                            <h3><?= e($member['name']) ?></h3>

                                            <p><?= e($member['designation']) ?></p>

                                            <p><?= e($member['department']) ?></p>

                                        </div>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </div>

                        </section>

                        <section class="panel" id="gallery">

                            <h2 class="panel-heading">
                                Photo Gallery
                            </h2>

                            <div class="panel-body">

                                <?php if (empty($gallery)): ?>

                                    <p>No images available.</p>

                                <?php else: ?>

                                    <?php foreach ($gallery as $photo): ?>

                                        <div class="institution-item">
                                            <?= e($photo['title'] ?? 'Gallery image') ?>
                                        </div>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </div>

                        </section>

                    </div>

                    <aside class="sidebar">

                        <section class="panel">

                            <h2 class="panel-heading">
                                Important Links
                            </h2>

                            <div class="sidebar-links">

                                <a href="#about">About Institution</a>
                                <a href="#notices">Notice Board</a>
                                <a href="#faculty">Faculty Members</a>
                                <a href="#gallery">Photo Gallery</a>
                                <a href="/educonnect/">Central Portal</a>

                            </div>

                        </section>

                        <section class="panel" id="contact">

                            <h2 class="panel-heading">
                                Contact Information
                            </h2>

                            <div class="panel-body">

                                <p>
                                    <strong>Email:</strong>
                                    <?= e($info['email'] ?? 'Not available') ?>
                                </p>

                                <p>
                                    <strong>Phone:</strong>
                                    <?= e($info['phone'] ?? 'Not available') ?>
                                </p>

                                <p>
                                    <strong>Address:</strong>
                                    <?= e($info['address'] ?? 'Not available') ?>
                                </p>

                                <p>
                                    <strong>Source Website:</strong>
                                    <?= e($organization['website_url']) ?>
                                </p>

                            </div>

                        </section>

                    </aside>

                </div>

            <?php endif; ?>
        </main>

        <footer class="site-footer">

            <h3><?= e($name) ?></h3>

            <p>Powered by EduConnect</p>

            <p>&copy; <?= date('Y') ?> EduConnect</p>

        </footer>

    </div>

</body>
<script src="/educonnect/assets/js/script.js"></script>
<script src="/educonnect/assets/js/navigation.js"></script>

</html>
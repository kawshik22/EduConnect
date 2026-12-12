
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>EduConnect | Central Educational Institution Portal</title>

    <link rel="icon" type="image/svg+xml"
          href="/educonnect/assets/images/educonnect-logo.svg">

    <link rel="stylesheet"
          href="/educonnect/assets/css/home-theme.css?v=<?= filemtime(__DIR__ . '/../assets/css/home-theme.css') ?>">
</head>

<body class="edu-home">

<div class="top-strip">
    <div class="container top-strip-inner">

        <span class="country-label">
            <span class="bd-flag"></span>
            Educational Institution Portal of Bangladesh
        </span>

        <span><?= date('l, d F Y') ?></span>

    </div>
</div>

<header class="home-header" id="homeHeader">

    <div class="container header-inner">

        <a href="/educonnect/" class="home-brand">
            <img
                src="/educonnect/assets/images/educonnect-logo.svg"
                alt="EduConnect">
        </a>

        <button class="menu-toggle"
                id="homeMenuToggle"
                aria-label="Toggle navigation"
                aria-expanded="false"
                aria-controls="homeNavigation">
            &#9776;
        </button>

        <nav class="home-navigation" id="homeNavigation">

            <a href="/educonnect/" class="nav-active">
                Home
            </a>

            <a href="#about">About</a>

            <a href="#institutions">Institutions</a>

            <a href="#how-it-works">How It Works</a>

            <a href="#connect" class="nav-connect">
                Connect Website &rarr;
            </a>

        </nav>

    </div>

</header>

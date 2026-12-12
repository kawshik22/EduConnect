
<footer class="home-footer">

    <div class="container footer-grid">

        <div class="footer-brand">

            <img
                src="/educonnect/assets/images/educonnect-logo.svg"
                alt="EduConnect">

            <p>
                A centralized digital platform for
                educational institution information
                and website integration.
            </p>

        </div>

        <div>

            <h3>Explore</h3>

            <a href="/educonnect/">Home</a>
            <a href="#institutions">Institutions</a>
            <a href="#connect">Connect Website</a>

        </div>

        <div>

            <h3>About the Platform</h3>

            <a href="#about">About EduConnect</a>
            <a href="#how-it-works">How It Works</a>

        </div>

        <div>

            <h3>Made for Education</h3>

            <p>
                <span class="bd-flag"></span>
                Bangladesh
            </p>

            <p>Educational Portal Development Project</p>

        </div>

    </div>

    <div class="footer-bottom">

        <div class="container">

            &copy; <?= date('Y') ?> EduConnect.
            All rights reserved.

        </div>

    </div>

</footer>

<button id="backToTop"
        class="back-to-top"
        aria-label="Back to top"
        hidden>
    &uarr;
</button>

<script src="/educonnect/assets/js/script.js"></script>

<script src="/educonnect/assets/js/home-animation.js?v=<?= filemtime(__DIR__ . '/../assets/js/home-animation.js') ?>"></script>

</body>
</html>

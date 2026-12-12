
document.addEventListener("DOMContentLoaded", function () {

    const header = document.getElementById("homeHeader");
    const backToTop = document.getElementById("backToTop");
    const menuToggle = document.getElementById("homeMenuToggle");
    const navigation = document.getElementById("homeNavigation");

    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    ).matches;

    // Sticky header and back-to-top button.

    function handleScroll() {

        if (header) {
            header.classList.toggle(
                "scrolled",
                window.scrollY > 40
            );
        }

        if (backToTop) {
            backToTop.hidden = window.scrollY < 400;
        }
    }

    window.addEventListener(
        "scroll",
        handleScroll,
        { passive: true }
    );

    handleScroll();

    if (backToTop) {

        backToTop.addEventListener("click", function () {

            window.scrollTo({
                top: 0,
                behavior: reducedMotion ? "auto" : "smooth"
            });

        });
    }

    // Responsive mobile navigation.

    if (menuToggle && navigation) {

        menuToggle.addEventListener("click", function () {

            const isOpen = navigation.classList.toggle("open");

            menuToggle.setAttribute(
                "aria-expanded",
                String(isOpen)
            );

        });

        navigation.querySelectorAll("a").forEach(function (link) {

            link.addEventListener("click", function () {

                navigation.classList.remove("open");

                menuToggle.setAttribute(
                    "aria-expanded",
                    "false"
                );

            });

        });
    }

    // Scroll reveal animation.

    if ("IntersectionObserver" in window && !reducedMotion) {

        const revealObserver = new IntersectionObserver(
            function (entries, observer) {

                entries.forEach(function (entry) {

                    if (entry.isIntersecting) {

                        entry.target.classList.add("visible");

                        observer.unobserve(entry.target);
                    }

                });

            },
            { threshold: 0.08 }
        );

        document.querySelectorAll(".reveal").forEach(
            function (element) {
                revealObserver.observe(element);
            }
        );

        document.body.classList.add("reveal-ready");

        // Animate real database statistics.

        const counterObserver = new IntersectionObserver(
            function (entries, observer) {

                entries.forEach(function (entry) {

                    if (!entry.isIntersecting) return;

                    const element = entry.target;
                    const target = Number(element.dataset.target);

                    if (!Number.isFinite(target)) return;

                    const startTime = performance.now();
                    const duration = 900;

                    function updateCounter(now) {

                        const progress = Math.min(
                            (now - startTime) / duration,
                            1
                        );

                        const eased =
                            1 - Math.pow(1 - progress, 3);

                        element.textContent = Math.round(
                            target * eased
                        );

                        if (progress < 1) {
                            requestAnimationFrame(updateCounter);
                        }

                    }

                    requestAnimationFrame(updateCounter);

                    observer.unobserve(element);

                });

            },
            { threshold: 0.3 }
        );

        document.querySelectorAll(".counter").forEach(
            function (element) {
                counterObserver.observe(element);
            }
        );

    }

    // Live institution search.

    const search = document.getElementById("institutionSearch");
    const cards = document.querySelectorAll(".directory-card");
    const emptyMessage = document.getElementById("searchEmpty");

    if (search) {

        search.addEventListener("input", function () {

            const query = search.value.trim().toLowerCase();

            let visibleCount = 0;

            cards.forEach(function (card) {

                const name = (
                    card.dataset.name || ""
                ).toLowerCase();

                const matches = name.includes(query);

                card.hidden = !matches;

                if (matches) visibleCount++;

            });

            if (emptyMessage) {
                emptyMessage.hidden = visibleCount !== 0;
            }

        });

    }

    // Graceful fallback for unavailable remote images.

    document.querySelectorAll(
        ".directory-logo img, .featured-card img"
    ).forEach(function (image) {

        function handleError() {

            if (image.parentElement.classList.contains(
                "directory-logo"
            )) {

                const fallback = document.createElement("span");

                fallback.textContent = "\u{1F393}";

                image.replaceWith(fallback);

            } else {

                image.style.visibility = "hidden";

            }

        }

        image.addEventListener("error", handleError);

        if (image.complete && image.naturalWidth === 0) {
            handleError();
        }

    });

});

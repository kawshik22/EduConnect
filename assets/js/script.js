document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("websiteForm");
    const message = document.getElementById("responseMessage");

    if (!form || !message) return;

    form.addEventListener("submit", async function (event) {
        event.preventDefault();

        const button = form.querySelector("button");
        const websiteUrl = document
            .getElementById("website_url")
            .value.trim();

        if (!websiteUrl) {
            message.textContent = "Please enter a website URL.";
            message.style.color = "red";
            return;
        }

        button.disabled = true;
        button.textContent = "Connecting...";

        message.textContent = "Retrieving institution information...";
        message.style.color = "#555";

        try {
            const response = await fetch(
                "/educonnect/organizations/register.php",
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        website_url: websiteUrl
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.error ||
                    result.message ||
                    "Unable to connect website."
                );
            }

            message.textContent =
                "Institution connected successfully!";

            message.style.color = "green";

            form.reset();

            setTimeout(function () {
    window.location.href =
        "/educonnect/institution.php?slug=" +
        encodeURIComponent(result.slug);
}, 1500);

        } catch (error) {
            message.textContent = error.message;
            message.style.color = "red";

        } finally {
            button.disabled = false;
            button.textContent = "Connect Website";
        }
    });
});

// Institution Banner Slider

document.addEventListener("DOMContentLoaded", function () {

    const slider = document.getElementById("bannerSlider");

    if (!slider) return;

    const slides = slider.querySelectorAll(".banner-slide");
    const dots = slider.querySelectorAll(".slider-dot");

    const prev = slider.querySelector(".slider-prev");
    const next = slider.querySelector(".slider-next");

    let currentIndex = 0;
    let timer;

    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    ).matches;

    if (slides.length === 0) return;

    function showSlide(index) {

        currentIndex =
            (index + slides.length) % slides.length;

        slides.forEach(function (slide, i) {
            slide.classList.toggle(
                "active",
                i === currentIndex
            );
        });

        dots.forEach(function (dot, i) {
            dot.classList.toggle(
                "active",
                i === currentIndex
            );

            dot.setAttribute(
                "aria-current",
                i === currentIndex ? "true" : "false"
            );
        });
    }

    function stopSlider() {
        clearInterval(timer);
    }

    function startSlider() {

        stopSlider();

        if (slides.length > 1 && !reducedMotion) {

            timer = setInterval(function () {
                showSlide(currentIndex + 1);
            }, 5000);
        }
    }

    if (prev) {
        prev.addEventListener("click", function () {
            showSlide(currentIndex - 1);
            startSlider();
        });
    }

    if (next) {
        next.addEventListener("click", function () {
            showSlide(currentIndex + 1);
            startSlider();
        });
    }

    dots.forEach(function (dot) {

        dot.addEventListener("click", function () {

            showSlide(Number(dot.dataset.index));

            startSlider();
        });
    });

    slider.addEventListener("mouseenter", stopSlider);
    slider.addEventListener("mouseleave", startSlider);

    slider.addEventListener("focusin", stopSlider);

    slider.addEventListener("focusout", function (event) {
        if (!slider.contains(event.relatedTarget)) {
            startSlider();
        }
    });

    // Handle unavailable remote images.

    slides.forEach(function (slide) {

        const image = slide.querySelector("img");

        if (!image) return;

        function handleImageError() {
            image.style.visibility = "hidden";
            slide.style.background = "#255b25";
        }

        image.addEventListener("error", handleImageError);

        if (image.complete && image.naturalWidth === 0) {
            handleImageError();
        }
    });

    showSlide(0);
    startSlider();

});
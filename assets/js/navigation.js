document.addEventListener("DOMContentLoaded", () => {

    const nav = document.querySelector(".dynamic-nav");

    if (!nav) return;

    const toggle = nav.querySelector(".mobile-menu-toggle");
    const menu = nav.querySelector(".nav-list");

    if (toggle && menu) {

        toggle.addEventListener("click", () => {

            const isOpen = menu.classList.toggle("is-open");

            toggle.setAttribute(
                "aria-expanded",
                String(isOpen)
            );

        });

    }

    const dropdowns = nav.querySelectorAll(".nav-dropdown");

    dropdowns.forEach(dropdown => {

        dropdown.addEventListener("toggle", () => {

            if (!dropdown.open) return;

            dropdowns.forEach(other => {

                if (
                    other !== dropdown &&
                    !other.contains(dropdown) &&
                    !dropdown.contains(other)
                ) {
                    other.open = false;
                }

            });

        });

    });

    document.addEventListener("click", event => {

        if (!nav.contains(event.target)) {

            dropdowns.forEach(dropdown => {
                dropdown.open = false;
            });

            if (menu && toggle) {

                menu.classList.remove("is-open");

                toggle.setAttribute(
                    "aria-expanded",
                    "false"
                );

            }

        }

    });

    document.addEventListener("keydown", event => {

        if (event.key === "Escape") {

            dropdowns.forEach(dropdown => {
                dropdown.open = false;
            });

        }

    });

});
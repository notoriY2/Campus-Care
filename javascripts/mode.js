document.addEventListener("DOMContentLoaded", function() {
    const toggle = document.getElementById("darkModeToggle");
    const lightIcon = document.querySelector(".light-icon");
    const darkIcon = document.querySelector(".dark-icon");
    const body = document.body;

    // Check localStorage for theme preference
    const currentTheme = localStorage.getItem("theme");

    if (currentTheme === "dark") {
        body.classList.add("dark-theme");
        darkIcon.classList.add("active");
        lightIcon.classList.remove("active");
    } else {
        body.classList.add("light-theme");
        lightIcon.classList.add("active");
        darkIcon.classList.remove("active");
    }

    // Toggle dark mode
    toggle.addEventListener("click", () => {
        if (body.classList.contains("dark-theme")) {
            body.classList.remove("dark-theme");
            body.classList.add("light-theme");
            lightIcon.classList.add("active");
            darkIcon.classList.remove("active");
            localStorage.setItem("theme", "light");
        } else {
            body.classList.remove("light-theme");
            body.classList.add("dark-theme");
            darkIcon.classList.add("active");
            lightIcon.classList.remove("active");
            localStorage.setItem("theme", "dark");
        }
    });
});
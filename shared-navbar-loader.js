document.addEventListener("DOMContentLoaded", function () {
    const isFoodhubPage = window.location.pathname.includes("/foodhub/");
    const navbarPath = isFoodhubPage ? "navbar.html" : "foodhub/navbar.html";

    fetch(navbarPath)
        .then(response => response.text())
        .then(data => {
            const navbar = document.getElementById("navbar");
            navbar.innerHTML = data;

            if (!isFoodhubPage) {
                navbar.querySelectorAll("a[href]").forEach(link => {
                    const href = link.getAttribute("href");
                    if (href && !href.startsWith("#") && !href.startsWith("http") && !href.startsWith("../") && !href.startsWith("foodhub/")) {
                        link.setAttribute("href", `foodhub/${href}`);
                    }
                });
            }
        });
});

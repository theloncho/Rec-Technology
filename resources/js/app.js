const menu = document.querySelector(".menu-toggle");
const nav = document.querySelector("#main-nav");
menu?.addEventListener("click", () => {
    const open = menu.getAttribute("aria-expanded") !== "true";
    menu.setAttribute("aria-expanded", String(open));
    nav.classList.toggle("is-open", open);
});
document.addEventListener("keydown", (event) => {
    if (
        event.key === "Escape" &&
        menu?.getAttribute("aria-expanded") === "true"
    ) {
        menu.setAttribute("aria-expanded", "false");
        nav.classList.remove("is-open");
        menu.focus();
    }
});
document.querySelectorAll("[data-submit-once]").forEach((form) => {
    form.addEventListener("submit", () => {
        const button = form.querySelector("button[type=submit]");
        button.disabled = true;
        button.textContent = button.dataset.loadingText;
    });
});
// Restore controls when navigating back from a page cached by the browser.
window.addEventListener("pageshow", (event) => {
    if (event.persisted) window.location.reload();
});

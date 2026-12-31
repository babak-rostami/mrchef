/** کپی کد رهگیری توی صفحه‌ی سفارش مشتری. */
function init() {
    const input = document.querySelector("[data-tracking-input]");
    const button = document.querySelector("[data-copy-btn]");
    const label = document.querySelector("[data-copy-label]");

    if (!input || !button) return;

    button.addEventListener("click", async () => {
        try {
            await navigator.clipboard.writeText(input.value);
        } catch {
            // روی http یا مرورگرهای قدیمی clipboard API نیست
            input.select();
            document.execCommand("copy");
        }

        if (label) {
            label.textContent = "کپی شد";
            setTimeout(() => (label.textContent = "کپی کد رهگیری"), 2000);
        }
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
} else {
    init();
}

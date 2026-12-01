import axios from "axios";

const PANELS = ["loading", "ready", "error"];

// لینکی که کمتر از این مدت به انقضاش مونده رو دوباره از سرور می‌گیریم (فاصله‌ی ایمنی)
const SAFETY_MARGIN_MS = 10 * 1000;

function describeError(error) {
    const response = error?.response;

    if (!response) {
        return "ارتباط با سرور برقرار نشد. اتصال اینترنت خود را بررسی کنید.";
    }

    if (response.status === 401 || response.status === 419) {
        return "نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.";
    }

    if (response.status === 429) {
        return "درخواست‌ها زیاد بود. کمی صبر کنید و دوباره تلاش کنید.";
    }

    // ۵۰۳: ربات توی .env تنظیم نشده؛ پیام فارسی خودِ سرور
    if (response.status === 503 && typeof response.data?.message === "string") {
        return response.data.message;
    }

    return "دریافت لینک اتصال با مشکل مواجه شد. دوباره تلاش کنید.";
}

/**
 * مودال یک پیام‌رسان: با باز شدن، لینک اتصالِ کاربر رو از سرور می‌گیره و نشون میده. همین.
 *
 * - سرور تعیین می‌کنه کدوم لینک معتبره: تا پایان اعتبار هر بار همون لینک برمی‌گرده و فقط بعد
 *   از انقضا لینک جدید ساخته میشه. اینجا چیزی درباره‌ی اعتبار تصمیم گرفته نمیشه.
 * - تا وقتی لینک معتبره، باز و بسته‌کردن مودال درخواست تازه‌ای نمی‌فرسته.
 * - هیچ polling یا رفرش خودکاری وجود نداره؛ بعد از اتصال، کاربر صفحه رو خودش رفرش می‌کنه.
 */
function setupModal(root) {
    const key = root.dataset.messengerModal;
    const modalId = `messenger-${key}`;

    const linkInput = root.querySelector("[data-link-input]");
    const botLink = root.querySelector("[data-bot-link]");
    const copyBtn = root.querySelector("[data-copy-btn]");
    const copyLabel = root.querySelector("[data-copy-label]");
    const errorText = root.querySelector("[data-error-text]");

    let cached = null; // { url, validUntil }
    let loading = false;

    function showPanel(name) {
        PANELS.forEach((panel) => {
            root.querySelector(`[data-panel="${panel}"]`)?.classList.toggle("hidden", panel !== name);
        });
    }

    function showLink(url) {
        linkInput.value = url;
        botLink.href = url;
        showPanel("ready");
    }

    async function open() {
        window.openModal(modalId);

        if (cached && Date.now() < cached.validUntil) {
            showLink(cached.url);
            return;
        }

        if (loading) return;

        loading = true;
        showPanel("loading");

        try {
            const { data } = await axios.post(root.dataset.linkUrl);

            if (!data?.url) {
                throw new Error("invalid-response");
            }

            cached = {
                url: data.url,
                validUntil: Date.now() + (Number(data.expires_in) || 0) * 1000 - SAFETY_MARGIN_MS,
            };

            showLink(data.url);
        } catch (error) {
            errorText.textContent = describeError(error);
            showPanel("error");
        } finally {
            loading = false;
        }
    }

    copyBtn.addEventListener("click", async () => {
        try {
            await navigator.clipboard.writeText(linkInput.value);
        } catch {
            // روی http یا مرورگرهای قدیمی clipboard API نیست
            linkInput.select();
            document.execCommand("copy");
        }

        copyLabel.textContent = "کپی شد";
        setTimeout(() => (copyLabel.textContent = "کپی لینک"), 2000);
    });

    root.querySelectorAll('[data-action="retry"]').forEach((btn) => btn.addEventListener("click", open));

    document.querySelectorAll(`[data-messenger-open="${key}"]`).forEach((btn) => {
        btn.addEventListener("click", open);
    });
}

function init() {
    document.querySelectorAll("[data-messenger-modal]").forEach(setupModal);
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
} else {
    init();
}

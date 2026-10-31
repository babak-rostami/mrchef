import axios from "axios";
import { extractError, hideFeedback, showFeedback } from "./feedback";

const MAX_BYTES = 2 * 1024 * 1024;
const ALLOWED_TYPES = ["image/jpeg", "image/png", "image/webp"];
const ALLOWED_EXTENSIONS = ["jpg", "jpeg", "png", "webp"];

const HEIC_MESSAGE =
    "فرمت HEIC/HEIF (آیفون) پشتیبانی نمی‌شود. تصویر را به JPG تبدیل کنید " +
    "یا در تنظیمات دوربین آیفون، فرمت «Most Compatible» را انتخاب کنید.";

/**
 * اعتبارسنجی اولیه‌ی فایل (فقط برای تجربه‌ی کاربری؛ اعتبارسنجی واقعی توی سرور انجام میشه).
 */
function validateFile(file) {
    const extension = (file.name.split(".").pop() || "").toLowerCase();

    if (["heic", "heif"].includes(extension) || /hei[cf]/i.test(file.type)) {
        return HEIC_MESSAGE;
    }

    const typeIsInvalid = file.type && !ALLOWED_TYPES.includes(file.type);
    if (typeIsInvalid || !ALLOWED_EXTENSIONS.includes(extension)) {
        return "فرمت تصویر معتبر نیست. فقط JPG، PNG یا WebP مجاز است.";
    }

    if (file.size > MAX_BYTES) {
        return "حجم تصویر نباید بیشتر از ۲ مگابایت باشد.";
    }

    return null;
}

function init() {
    const root = document.querySelector("[data-avatar-uploader]");
    if (!root) return;

    const input = root.querySelector("[data-avatar-input]");
    const trigger = root.querySelector("[data-avatar-trigger]");
    const loading = root.querySelector("[data-avatar-loading]");
    const feedback = document.querySelector("[data-avatar-feedback]");
    const url = root.dataset.url;

    let uploading = false;

    function setLoading(state) {
        uploading = state;
        trigger.disabled = state;
        input.disabled = state;
        loading.classList.toggle("hidden", !state);
        loading.classList.toggle("flex", state);
    }

    /** همه‌ی تصاویر پروفایل صفحه (کارت داشبورد = full، هدر = thumb) رو آپدیت می‌کنه */
    function setAvatars({ image_url, thumb_url }) {
        document.querySelectorAll('[data-user-avatar="full"]').forEach((img) => (img.src = image_url));
        document.querySelectorAll('[data-user-avatar="thumb"]').forEach((img) => (img.src = thumb_url));
    }

    async function upload(file) {
        const fullImages = [...document.querySelectorAll('[data-user-avatar="full"]')];
        const previousSources = fullImages.map((img) => img.src);
        const previewUrl = URL.createObjectURL(file);

        setLoading(true);
        hideFeedback(feedback);
        fullImages.forEach((img) => (img.src = previewUrl)); // پیش‌نمایش فوری

        const formData = new FormData();
        formData.append("avatar", file);

        try {
            const { data } = await axios.post(url, formData);

            // پاسخ غیر JSON (مثلاً ریدایرکت به صفحه‌ی دیگه) یعنی چیزی درست پیش نرفته
            if (!data?.image_url || !data?.thumb_url) {
                throw new Error("invalid-response");
            }

            setAvatars(data);
            showFeedback(feedback, "success", data.message);
        } catch (error) {
            fullImages.forEach((img, index) => (img.src = previousSources[index]));

            const message =
                error.message === "invalid-response"
                    ? "پاسخ نامعتبر از سرور دریافت شد. صفحه را دوباره بارگذاری کنید."
                    : extractError(error, "ذخیره‌ی تصویر با مشکل مواجه شد. لطفاً دوباره تلاش کنید.");

            showFeedback(feedback, "error", message);
        } finally {
            URL.revokeObjectURL(previewUrl);
            input.value = ""; // انتخاب مجدد همون فایل هم کار کنه
            setLoading(false);
        }
    }

    trigger.addEventListener("click", () => {
        if (!uploading) input.click();
    });

    input.addEventListener("change", () => {
        const file = input.files?.[0];
        if (!file || uploading) return;

        const problem = validateFile(file);
        if (problem) {
            input.value = "";
            showFeedback(feedback, "error", problem);
            return;
        }

        upload(file);
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
} else {
    init();
}

import axios from "axios";
import { extractError, hideFeedback, showFeedback } from "./feedback";

const PERSIAN_DIGITS = "۰۱۲۳۴۵۶۷۸۹";

function formatTime(totalSeconds) {
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;

    return `${minutes}:${String(seconds).padStart(2, "0")}`.replace(/\d/g, (digit) => PERSIAN_DIGITS[digit]);
}

/**
 * دکمه‌ی «ارسال ایمیل فعال‌سازی».
 *
 * مرجع اصلی همه‌ی محدودیت‌ها سرورِ (cooldown، قفل هم‌زمانی، سقف درخواست). شمارش معکوسی که اینجا
 * نشون داده میشه فقط تجربه‌ی کاربریه و از مقدار «retry_after» که سرور برمی‌گردونه ساخته میشه؛
 * پس با رفرش، تب دیگه یا مرورگر دیگه هم سرور جلوی ارسال زودهنگام رو می‌گیره.
 */
function init() {
    const button = document.querySelector("[data-email-verify-btn]");
    if (!button) return;

    const label = button.querySelector("[data-email-verify-label]");
    const spinner = button.querySelector("[data-email-verify-spinner]");
    const feedback = document.querySelector("[data-email-verify-feedback]");
    const idleText = label.textContent;
    const url = button.dataset.url;

    let sending = false;
    let deadline = 0; // زمان پایان انتظار (میلی‌ثانیه)
    let timer = null;

    function remainingSeconds() {
        return Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    }

    function render() {
        const remaining = remainingSeconds();

        spinner.classList.toggle("hidden", !sending);

        if (sending) {
            button.disabled = true;
            label.textContent = "در حال ارسال...";
        } else if (remaining > 0) {
            button.disabled = true;
            label.textContent = `ارسال مجدد تا ${formatTime(remaining)} دیگر`;
        } else {
            button.disabled = false;
            label.textContent = idleText;
        }
    }

    function startCooldown(seconds) {
        deadline = Date.now() + Math.max(0, seconds) * 1000;
        clearInterval(timer);

        if (seconds > 0) {
            timer = setInterval(() => {
                render();
                if (remainingSeconds() === 0) clearInterval(timer);
            }, 1000);
        }

        render();
    }

    async function send() {
        if (sending || remainingSeconds() > 0) return;

        sending = true;
        hideFeedback(feedback);
        render();

        try {
            const { data } = await axios.post(url);

            // پاسخ غیر JSON (مثلاً ریدایرکت) یعنی ارسال تایید نشده؛ پیام موفقیت کاذب نشون نمیدیم
            if (typeof data?.message !== "string") {
                throw new Error("invalid-response");
            }

            showFeedback(feedback, "success", data.message);
            startCooldown(Number(data.retry_after) || 0);
        } catch (error) {
            const response = error.response;

            if (response?.status === 409 && response.data?.verified) {
                showFeedback(feedback, "info", response.data.message);
                setTimeout(() => window.location.reload(), 1500);
                return;
            }

            if (response?.status === 429) {
                const retryAfter = Number(response.data?.retry_after ?? response.headers?.["retry-after"]) || 60;
                startCooldown(retryAfter);
            }

            const message =
                error.message === "invalid-response"
                    ? "پاسخ نامعتبر از سرور دریافت شد. صفحه را دوباره بارگذاری کنید."
                    : extractError(error, "ارسال ایمیل با مشکل مواجه شد. چند دقیقه دیگر دوباره تلاش کنید.");

            showFeedback(feedback, "error", message);
        } finally {
            sending = false;
            render();
        }
    }

    button.addEventListener("click", send);

    // زمان باقی‌مانده‌ای که سرور موقع رندر صفحه اعلام کرده (مثلاً بعد از رفرش)
    startCooldown(parseInt(button.dataset.remaining || "0", 10));
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
} else {
    init();
}

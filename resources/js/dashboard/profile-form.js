import { handleForm } from "../component/form/index";

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const PHONE_PATTERN = /^09\d{9}$/;
const USERNAME_PATTERN = /^[a-z0-9]{3,30}$/i;

/** ارقام فارسی/عربی → انگلیسی و حذف هر چیزی که رقم نیست (برای تایپ زنده) */
function normalizeDigits(value) {
    return value
        .replace(/[۰-۹]/g, (digit) => "۰۱۲۳۴۵۶۷۸۹".indexOf(digit))
        .replace(/[٠-٩]/g, (digit) => "٠١٢٣٤٥٦٧٨٩".indexOf(digit))
        .replace(/[^0-9]/g, "");
}

/** همون نرمال‌سازی سمت سرور: 98912... / 0098912... → 0912... */
function normalizePhone(value) {
    const digits = normalizeDigits(value);
    const match = digits.match(/^(?:0098|98)(9\d{9})$/);

    return match ? `0${match[1]}` : digits;
}

/** خطا رو توی همون المان‌هایی نشون میده که کامپوننت x-form استفاده می‌کنه */
function showFieldError(field, message) {
    const error = document.getElementById(`${field.id}-bf-error`);
    const hint = document.getElementById(`${field.id}-bf-msg`);

    if (error) {
        error.textContent = message;
        error.classList.remove("hidden");
    }

    hint?.classList.add("hidden");
    field.classList.add("border-red-400");
}

/**
 * اعتبارسنجی فرانتِ فرم پروفایل (هم فرم خودِ کاربر، هم فرم ادمین) روی کامپوننت‌های x-form.
 * فیلدهای اختیاری (ایمیل تاییدشده، نام کاربری) اگه توی صفحه نباشن، نادیده گرفته میشن.
 * اعتبارسنجی اصلی و نهایی سمت سرور انجام میشه.
 */
export function initProfileForm(formId) {
    const start = () => {
        const form = document.getElementById(formId);
        if (!form) return;

        const emailInput = document.getElementById("email");
        const phoneInput = document.getElementById("phone");
        const usernameInput = document.getElementById("username");

        [emailInput, phoneInput, usernameInput].forEach((field) => field?.setAttribute("dir", "ltr"));

        phoneInput?.addEventListener("input", () => {
            phoneInput.value = normalizeDigits(phoneInput.value);
        });

        usernameInput?.addEventListener("input", () => {
            usernameInput.value = usernameInput.value.replace(/[^a-zA-Z0-9]/g, "").toLowerCase();
        });

        // این listener قبل از handleForm ثبت میشه: خطاها رو توی DOM می‌ذاره و بعد handleForm
        // (که خطاهای قابل‌مشاهده‌ی فرم رو می‌خونه) از ارسال فرم جلوگیری می‌کنه.
        form.addEventListener("submit", () => {
            if (phoneInput) {
                phoneInput.value = normalizePhone(phoneInput.value);
            }

            if (emailInput) {
                const email = emailInput.value.trim();
                if (email !== "" && !EMAIL_PATTERN.test(email)) {
                    showFieldError(emailInput, "ایمیل واردشده معتبر نیست");
                }
            }

            if (phoneInput) {
                const phone = phoneInput.value.trim();
                if (phone !== "" && !PHONE_PATTERN.test(phone)) {
                    showFieldError(phoneInput, "شماره تلفن باید به‌صورت 09123456789 باشد");
                }
            }

            if (usernameInput) {
                const username = usernameInput.value.trim();
                if (username !== "" && !USERNAME_PATTERN.test(username)) {
                    showFieldError(usernameInput, "نام کاربری باید ۳ تا ۳۰ حرف انگلیسی یا عدد باشد");
                }
            }
        });

        // ارسال نهایی؛ دکمه‌ی ثبت موقع ارسال غیرفعال میشه (جلوگیری از ثبت چندباره)
        handleForm(formId, ({ is_error }) => {
            if (!is_error) {
                form.submit();
            }
        });
    };

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", start);
    } else {
        start();
    }
}

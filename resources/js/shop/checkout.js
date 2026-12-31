import { handleForm } from "../component/form/index";

const FORM_ID = "shop-checkout-form";
const MOBILE_PATTERN = /^09\d{9}$/;
const POSTAL_PATTERN = /^\d{10}$/;

/** ارقام فارسی/عربی → انگلیسی و حذف هر چیزی که رقم نیست */
function normalizeDigits(value) {
    return value
        .replace(/[۰-۹]/g, (digit) => "۰۱۲۳۴۵۶۷۸۹".indexOf(digit))
        .replace(/[٠-٩]/g, (digit) => "٠١٢٣٤٥٦٧٨٩".indexOf(digit))
        .replace(/[^0-9]/g, "");
}

/** همون نرمال‌سازی سمت سرور (CheckoutRequest): 98912... و 0098912... → 0912... */
function normalizeMobile(value) {
    const digits = normalizeDigits(value);
    const match = digits.match(/^(?:0098|98)(9\d{9})$/);

    return match ? `0${match[1]}` : digits;
}

/** خطا رو توی همون المان‌هایی نشون میده که کامپوننت x-form استفاده می‌کنه */
function showFieldError(field, message) {
    const error = document.getElementById(`${field.id}-bf-error`);

    if (error) {
        error.textContent = message;
        error.classList.remove("hidden");
    }

    document.getElementById(`${field.id}-bf-msg`)?.classList.add("hidden");
    field.classList.add("border-red-400");
}

function init() {
    const form = document.getElementById(FORM_ID);
    if (!form) return;

    const mobile = document.getElementById("recipient_mobile");
    const postal = document.getElementById("postal_code");

    [mobile, postal].forEach((field) => field?.setAttribute("dir", "ltr"));

    mobile?.addEventListener("input", () => {
        mobile.value = normalizeDigits(mobile.value);
    });

    postal?.addEventListener("input", () => {
        postal.value = normalizeDigits(postal.value).slice(0, 10);
    });

    // قبل از handleForm ثبت میشه: خطاها رو توی DOM می‌ذاره و بعد handleForm (که خطاهای قابل‌مشاهده رو
    // می‌خونه) جلوی ارسال رو می‌گیره. اعتبارسنجی اصلی و نهایی سمت سرور انجام میشه.
    form.addEventListener("submit", () => {
        if (mobile) {
            mobile.value = normalizeMobile(mobile.value);

            if (mobile.value !== "" && !MOBILE_PATTERN.test(mobile.value)) {
                showFieldError(mobile, "شماره موبایل باید به‌صورت 09123456789 باشد");
            }
        }

        if (postal && postal.value !== "" && !POSTAL_PATTERN.test(postal.value)) {
            showFieldError(postal, "کد پستی باید ۱۰ رقم باشد");
        }
    });

    // ارسال نهایی؛ دکمه‌ی ثبت موقع ارسال غیرفعال میشه (جلوگیری از ثبت چندباره)
    handleForm(FORM_ID, ({ is_error }) => {
        if (!is_error) {
            form.submit();
        }
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
} else {
    init();
}

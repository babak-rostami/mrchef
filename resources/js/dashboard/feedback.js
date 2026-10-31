const STYLES = {
    success: ["bg-green-100", "text-green-800"],
    error: ["bg-red-100", "text-red-800"],
    info: ["bg-blue-100", "text-blue-800"],
};

const ALL_STYLE_CLASSES = Object.values(STYLES).flat();

/**
 * پیام موفقیت/خطا رو توی یه المان (با aria-live) نشون میده.
 */
export function showFeedback(element, type, message) {
    if (!element) return;

    element.classList.remove(...ALL_STYLE_CLASSES);
    element.classList.add(...(STYLES[type] ?? STYLES.info));
    element.textContent = message;
    element.classList.remove("hidden");
}

export function hideFeedback(element) {
    if (!element) return;

    element.classList.add("hidden");
    element.textContent = "";
}

/**
 * پیام فارسیِ مناسب برای خطای axios. متن خطای سرور فقط برای وضعیت‌هایی نشون داده میشه
 * که خودمون با پیام فارسی ساختیمشون (۴۰۹ و ۴۲۹ و ۴۲۲)؛ برای بقیه‌ی وضعیت‌ها (مخصوصاً ۵۰۰)
 * هیچ‌وقت جزئیات فنی نشون داده نمیشه.
 */
export function extractError(error, fallback) {
    const response = error?.response;

    if (!response) {
        return "ارتباط با سرور برقرار نشد. اتصال اینترنت خود را بررسی کنید.";
    }

    if (response.status === 401) {
        return "نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید و وارد شوید.";
    }

    if (response.status === 419) {
        return "اعتبار صفحه به پایان رسیده است. صفحه را دوباره بارگذاری کنید.";
    }

    if (response.status === 422) {
        const firstError = Object.values(response.data?.errors ?? {})[0]?.[0];
        if (firstError) return firstError;
    }

    if ([409, 429].includes(response.status) && typeof response.data?.message === "string") {
        return response.data.message;
    }

    return fallback;
}

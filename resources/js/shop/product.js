/**
 * انتخابگر صفحه‌ی محصول: گالری، انتخاب ویژگی‌ها (حجم، بسته‌بندی، ...) و نمایش قیمت/موجودیِ همون ترکیب.
 *
 * قیمت‌ها فقط برای «نمایش» از JSON سرور میان (data-config)؛ قیمت واقعیِ سفارش همیشه سمت سرور و از
 * دیتابیس خونده میشه (CartService)، پس دست‌کاری این مقدارها روی مبلغ پرداختی اثری نداره.
 */
const root = document.getElementById("shop-product");

if (root) {
    init(root);
}

function init(root) {
    const config = JSON.parse(root.dataset.config || "{}");
    const groups = config.groups || [];
    const variants = config.variants || [];
    const maxQuantity = config.maxQuantity || 20;

    const $ = (selector) => root.querySelector(selector);
    const priceEl = $("[data-price]");
    const regularEl = $("[data-regular]");
    const discountEl = $("[data-discount]");
    const stockEl = $("[data-stock]");
    const skuEl = $("[data-sku]");
    const variantInput = $("[data-variant-input]");
    const qtyInput = $("[data-qty]");
    const addBtn = $("[data-add]");
    const addLabel = $("[data-add-label]");
    const mainImage = $("[data-main-image]");
    const optionButtons = [...root.querySelectorAll("[data-option]")];

    const currency = root.dataset.currency || "تومان";
    const originalImage = mainImage?.getAttribute("src");
    const format = (value) => Number(value).toLocaleString("en-US");

    // ───────────── گالری ─────────────
    root.querySelectorAll("[data-thumb]").forEach((thumb) => {
        thumb.addEventListener("click", () => {
            if (mainImage) mainImage.src = thumb.dataset.src;
        });
    });

    if (variants.length === 0) {
        clampQuantity(config.simple?.available ?? 0);
        return;
    }

    // ───────────── انتخاب ترکیب ─────────────
    const selected = {};

    const preselected = variants.find((variant) => variant.id === config.selected);
    if (preselected) {
        Object.assign(selected, preselected.options);
    }

    const matches = (variant, choice) =>
        Object.entries(choice).every(([group, value]) => variant.options[group] === value);

    const findVariant = () => {
        if (groups.some((group) => selected[group.id] === undefined)) return null;

        return variants.find((variant) => matches(variant, selected)) ?? null;
    };

    // آیا ترکیبی هست که این مقدار + بقیه‌ی انتخاب‌های فعلی رو داشته باشه؟
    const isReachable = (groupId, valueId) => {
        const others = { ...selected };
        delete others[groupId];

        return variants.some((variant) => variant.options[groupId] === valueId && matches(variant, others));
    };

    optionButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const groupId = Number(button.dataset.group);
            const valueId = Number(button.dataset.value);

            // کلیک روی مقدار انتخاب‌شده، انتخاب رو برمی‌داره
            if (selected[groupId] === valueId) {
                delete selected[groupId];
            } else {
                selected[groupId] = valueId;

                // انتخاب‌هایی که با مقدار جدید ترکیبی ندارن حذف میشن
                Object.keys(selected).forEach((otherGroup) => {
                    if (Number(otherGroup) === groupId) return;

                    const stillValid = variants.some(
                        (variant) =>
                            variant.options[groupId] === valueId &&
                            variant.options[otherGroup] === selected[otherGroup]
                    );

                    if (!stillValid) delete selected[otherGroup];
                });
            }

            render();
        });
    });

    function clampQuantity(available) {
        if (!qtyInput) return;

        const max = Math.max(1, Math.min(available, maxQuantity));
        qtyInput.max = String(max);

        if (Number(qtyInput.value) > max) qtyInput.value = String(max);
        if (Number(qtyInput.value) < 1) qtyInput.value = "1";
    }

    function setPrice(variant) {
        if (!priceEl) return;

        priceEl.innerHTML = `${format(variant.price)} <span class="text-[0.72em] font-normal">${currency}</span>`;

        const hasDiscount = variant.discount > 0 && variant.regular > variant.price;
        regularEl?.classList.toggle("hidden", !hasDiscount);
        discountEl?.classList.toggle("hidden", !hasDiscount);

        if (hasDiscount) {
            regularEl.textContent = format(variant.regular);
            discountEl.textContent = `${variant.discount}٪ تخفیف`;
        }
    }

    function setStock(available) {
        if (!stockEl) return;

        stockEl.textContent =
            available < 1 ? "ناموجود" : available <= 5 ? `تنها ${available} عدد در انبار باقی مانده` : "موجود در انبار";
        stockEl.classList.toggle("text-emerald-700", available > 0);
        stockEl.classList.toggle("text-rose-600", available < 1);
    }

    function setAddButton(enabled, label) {
        if (addBtn) addBtn.disabled = !enabled;
        if (addLabel) addLabel.textContent = label;
    }

    function render() {
        optionButtons.forEach((button) => {
            const groupId = Number(button.dataset.group);
            const valueId = Number(button.dataset.value);
            const active = selected[groupId] === valueId;
            const reachable = isReachable(groupId, valueId);

            button.setAttribute("aria-pressed", active ? "true" : "false");
            button.classList.toggle("border-emerald-600", active);
            button.classList.toggle("bg-emerald-50", active);
            button.classList.toggle("font-bold", active);
            button.classList.toggle("ring-2", active);
            button.classList.toggle("ring-emerald-200", active);
            button.classList.toggle("opacity-40", !reachable && !active);
        });

        const variant = findVariant();

        if (variantInput) variantInput.value = variant ? String(variant.id) : "";

        if (!variant) {
            setAddButton(false, "ابتدا مشخصات را انتخاب کنید");
            if (mainImage && originalImage) mainImage.src = originalImage;
            return;
        }

        setPrice(variant);
        setStock(variant.available);
        clampQuantity(variant.available);
        setAddButton(variant.available > 0, variant.available > 0 ? "افزودن به سبد خرید" : "ناموجود");

        if (skuEl) skuEl.textContent = variant.sku || "";
        if (mainImage && variant.image) mainImage.src = variant.image;
    }

    render();
}

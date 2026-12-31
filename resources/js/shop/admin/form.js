import {
    handleForm,
    createCkeditors,
    createImages,
    ckeditorUploadUrl,
} from "../../component/form/index";
import "../../utils/button.js";

/**
 * ورودی JS صفحه‌های مدیریت فروشگاه (محصول، دسته‌بندی، ویژگی).
 * هر فرمی که data-shop-form داره، با همون handleForm پروژه اعتبارسنجی فرانت می‌گیره و بعد عادی ارسال میشه.
 * تنظیمات هر فرم با data-attributeهاش مشخص میشه:
 *   data-editor-id / data-editor-model / data-editor-field → CKEditor + آپلود عکس داخل متن
 *   data-images="image,other"                              → انتخاب تصویر با پیش‌نمایش
 *   data-slug-auto [data-slug-from="title"]                → پر کردن خودکار اسلاگ از روی عنوان (فقط حروف لاتین)
 */

function slugify(value) {
    return value
        .toLowerCase()
        .replace(/[^a-z0-9\s-]/g, "")
        .trim()
        .replace(/\s+/g, "-")
        .replace(/-+/g, "-")
        .replace(/^-|-$/g, "");
}

document.querySelectorAll("form[data-shop-form]").forEach((form) => {
    if (form.dataset.editorId) {
        createCkeditors([
            {
                id: form.dataset.editorId,
                url: ckeditorUploadUrl(
                    form.dataset.editorModel,
                    form.dataset.editorField,
                    form.id,
                ),
            },
        ]);
    }

    if (form.dataset.images) {
        createImages(form.dataset.images.split(","));
    }

    handleForm(form.id, ({ is_error }) => {
        if (!is_error) {
            form.submit();
        }
    });

    // اسلاگ خودکار از عنوان؛ تا وقتی ادمین خودش توی اسلاگ ننوشته
    if (form.dataset.slugAuto !== undefined) {
        const source = form.querySelector(`#${form.dataset.slugFrom || "title"}`);
        const slug = form.querySelector("#slug");

        if (source && slug) {
            slug.addEventListener("input", () => (slug.dataset.touched = "1"));
            source.addEventListener("input", () => {
                if (!slug.dataset.touched) {
                    slug.value = slugify(source.value);
                }
            });
        }
    }

    // با «تنوع دارد» قیمت/موجودی/SKU خودِ محصول مخفی میشه (قیمت هر ترکیب جداگانه ثبت میشه)
    const hasVariants = form.querySelector("#has_variants");
    const simpleFields = form.querySelector("[data-simple-fields]");

    if (hasVariants && simpleFields) {
        const sync = () =>
            simpleFields.classList.toggle("hidden", hasVariants.value === "1");

        hasVariants.addEventListener("change", sync);
        sync();
    }
});

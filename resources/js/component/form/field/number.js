//-----------------------------------------------------------------------------------------------//
// اعتبارسنجی فیلدهای عددی هنگام ثبت فرم
//-----------------------------------------------------------------------------------------------//
export function checkNumbersIsCorrect(form_id) {
    const form = document.getElementById(form_id);

    if (!form) return;

    const inputs = form.querySelectorAll(".bf-number-input");

    inputs.forEach((field) => {
        // بررسی معتبر بودن عدد صحیح یا اعشاری
        if (!checkDecimalError(field)) {
            return;
        }

        // بررسی حداقل مقدار
        checkMinNumberError([field]);

        // بررسی حداکثر مقدار
        checkMaxNumberError(field);
    });
}

//-----------------------------------------------------------------------------------------------//
// هنگام تایپ، اعداد فارسی و عربی را تبدیل کن و فقط عدد و نقطه اعشار را بپذیر
//-----------------------------------------------------------------------------------------------//
document.querySelectorAll(".bf-number-input").forEach((field) => {
    field.addEventListener("input", function () {
        // ابتدا فرمت ورودی را اصلاح کن
        addNumberFormat(this.id);

        // سپس محدودیت حداکثر را بررسی کن
        addMaxNumberLimit(this.id);
    });
});

//-----------------------------------------------------------------------------------------------//
// بررسی معتبر بودن عدد صحیح یا اعشاری
// مثال معتبر: 12، 12.5، 0.25
// مثال نامعتبر: 12.، .5، 12.5.3
//-----------------------------------------------------------------------------------------------//
export function isValidDecimal(value) {
    return /^\d+(?:\.\d+)?$/.test(value);
}

//-----------------------------------------------------------------------------------------------//
// بررسی و نمایش خطای عدد اعشاری نامعتبر
//-----------------------------------------------------------------------------------------------//
function checkDecimalError(field) {
    const value = field.value;

    // فیلد خالی را اعتبارسنجی اجباری بررسی می‌کند
    if (value === "") return true;

    if (!isValidDecimal(value)) {
        showNumberError(
            field,
            `${getFieldTitle(field)} باید یک عدد صحیح یا اعشاری معتبر باشد`,
        );

        return false;
    }

    return true;
}

//-----------------------------------------------------------------------------------------------//
// تبدیل اعداد فارسی و عربی به انگلیسی و حذف کاراکترهای غیرمجاز
// فقط یک نقطه اعشار مجاز است
//-----------------------------------------------------------------------------------------------//
function addNumberFormat(id) {
    const field = document.getElementById(id);

    if (!field) return;

    let value = field.value
        // اعداد عربی به انگلیسی
        .replace(/[٠-٩]/g, (d) => "٠١٢٣٤٥٦٧٨٩".indexOf(d))
        // اعداد فارسی به انگلیسی
        .replace(/[۰-۹]/g, (d) => "۰۱۲۳۴۵۶۷۸۹".indexOf(d))
        // حذف کاراکترهای غیرمجاز
        .replace(/[^0-9.]/g, "");

    // فقط اولین نقطه اعشار باقی بماند
    const dotIndex = value.indexOf(".");

    if (dotIndex !== -1) {
        value =
            value.slice(0, dotIndex + 1) +
            value.slice(dotIndex + 1).replace(/\./g, "");
    }

    field.value = value;
}

//-----------------------------------------------------------------------------------------------//
// اگر مقدار از data-maxnumber بیشتر شد، آن را به حداکثر محدود کن
//-----------------------------------------------------------------------------------------------//
function addMaxNumberLimit(id) {
    const field = document.getElementById(id);

    if (!field) return;

    const value = field.value;
    const maxValue = field.dataset.maxnumber;

    // مقدار خالی یا اعشار ناقص را هنگام تایپ تغییر نده
    if (value === "" || value.endsWith(".")) return;

    // اگر محدودیت حداکثر تعریف نشده، بررسی نکن
    if (maxValue === undefined || maxValue === "") return;

    const inputNumber = Number(value);
    const maxNumber = Number(maxValue);

    if (
        Number.isFinite(inputNumber) &&
        Number.isFinite(maxNumber) &&
        inputNumber > maxNumber
    ) {
        field.value = String(maxNumber);
    }
}

//-----------------------------------------------------------------------------------------------//
// بررسی حداقل مقدار با data-minnumber
//-----------------------------------------------------------------------------------------------//
function checkMinNumberError(fields) {
    fields.forEach((field) => {
        const minValue = field.dataset.minnumber;

        // صفر هم می‌تواند حداقل مقدار معتبر باشد
        if (minValue === undefined || minValue === "") return;

        const minNumber = Number(minValue);
        const fieldValue = Number(field.value);

        if (
            field.value !== "" &&
            Number.isFinite(minNumber) &&
            fieldValue < minNumber
        ) {
            showNumberError(
                field,
                `${getFieldTitle(field)} نباید کمتر از ${minNumber} باشد`,
            );
        }
    });
}

//-----------------------------------------------------------------------------------------------//
// بررسی حداکثر مقدار با data-maxnumber هنگام ثبت فرم
//-----------------------------------------------------------------------------------------------//
function checkMaxNumberError(field) {
    const maxValue = field.dataset.maxnumber;

    if (maxValue === undefined || maxValue === "" || field.value === "") {
        return;
    }

    const maxNumber = Number(maxValue);
    const fieldValue = Number(field.value);

    if (Number.isFinite(maxNumber) && fieldValue > maxNumber) {
        showNumberError(
            field,
            `${getFieldTitle(field)} نباید بزرگتر از ${maxNumber} باشد`,
        );
    }
}

//-----------------------------------------------------------------------------------------------//
// دریافت عنوان فیلد
//-----------------------------------------------------------------------------------------------//
function getFieldTitle(field) {
    const titleElement = document.getElementById(field.id + "-bf-label");

    return titleElement ? titleElement.innerText : "این فیلد";
}

//-----------------------------------------------------------------------------------------------//
// نمایش خطای فیلد عددی
//-----------------------------------------------------------------------------------------------//
function showNumberError(field, message) {
    const fieldError = document.getElementById(field.id + "-bf-error");

    const fieldMsg = document.getElementById(field.id + "-bf-msg");

    fieldError?.classList.remove("hidden");
    fieldError?.classList.add("block");
    fieldMsg?.classList.add("hidden");
    field.classList.add("border-red-400");

    if (fieldError) {
        fieldError.innerText = message;
    }
}

//-----------------------------------------------------------------------------------------------//
// بررسی اجباری بودن فیلد عددی
//-----------------------------------------------------------------------------------------------//
export function addNumberRequire(input_id) {
    const field = document.getElementById(input_id);

    if (!field) return;

    if (field.value === "") {
        showNumberError(field, `${getFieldTitle(field)} را تکمیل کنید`);
    }
}

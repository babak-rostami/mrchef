import { isSetRequireSelect } from "./field/select";
import { checkInputsIsCorrect } from "./field/input";
import { checkTextareasIsCorrect } from "./field/textarea";
import { checkImagesIsCorrect } from "./field/image";
import { checkNumbersIsCorrect } from "./field/number";
import { checkCkeditorIsCorrect } from "./field/ckeditor";
import { requireValidation, removeErrorSectionOn } from "./action";

//-----------------------------------------------------------------------------------------------//
// بعد از سابمیت فرم، اعتبارسنجی فیلدها انجام می‌شود
//-----------------------------------------------------------------------------------------------//
export function validateForm(form_id) {
    // بررسی تکمیل فیلدهای اجباری
    requireValidation(form_id);

    // اعتبارسنجی اختصاصی هر نوع فیلد
    fieldValidation(form_id);

    // حذف خطاها هنگام تغییر مقدار فیلدها
    removeErrorSectionOn("change");
    removeErrorSectionOn("input");
}

//-----------------------------------------------------------------------------------------------//
// اعتبارسنجی اختصاصی انواع فیلدها
//-----------------------------------------------------------------------------------------------//
function fieldValidation(form_id) {
    // اعتبارسنجی select
    isSetRequireSelect(form_id);

    // اعتبارسنجی input
    checkInputsIsCorrect(form_id);

    // اعتبارسنجی textarea
    checkTextareasIsCorrect(form_id);

    // اعتبارسنجی image
    checkImagesIsCorrect(form_id);

    // اعتبارسنجی عدد صحیح و اعشاری، حداقل و حداکثر مقدار
    checkNumbersIsCorrect(form_id);

    // اعتبارسنجی CKEditor
    checkCkeditorIsCorrect(form_id);
}

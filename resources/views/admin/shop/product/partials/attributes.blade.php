{{-- ویژگی‌های اطلاعاتی (فقط نمایش توی جدول مشخصات): کشور سازنده، برند، روش نگهداری ... --}}
<section id="attributes" class="bg-gray-50 rounded-2xl p-5">
    <h2 class="font-bold text-lg mb-1">مشخصات محصول (ویژگی‌های اطلاعاتی)</h2>
    <p class="text-sm text-gray-500 mb-4">
        این مقدارها فقط برای اطلاع مشتری در جدول مشخصات نمایش داده می‌شوند. ویژگی‌ها را از
        <a href="{{ route('admin.shop.attributes.index') }}" class="text-blue-600 hover:underline">بخش ویژگی‌ها</a> مدیریت کنید.
    </p>

    @if ($infoAttributes->isEmpty())
        <p class="text-sm text-gray-500">هنوز ویژگی اطلاعاتی‌ای تعریف نشده است.</p>
    @else
        <form action="{{ route('admin.shop.products.attributes.update', $product->id) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($infoAttributes as $attribute)
                    @php $row = $infoRows->get($attribute->id); @endphp

                    <div>
                        <label for="info-{{ $attribute->id }}" class="block mb-1 font-semibold text-sm">{{ $attribute->name }}</label>

                        @if ($attribute->values->isNotEmpty())
                            <select id="info-{{ $attribute->id }}" name="info[{{ $attribute->id }}][value_id]"
                                class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                                <option value="">—</option>
                                @foreach ($attribute->values as $value)
                                    <option value="{{ $value->id }}" @selected((int) old("info.{$attribute->id}.value_id", $row?->attribute_value_id) === $value->id)>{{ $value->value }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" id="info-{{ $attribute->id }}" name="info[{{ $attribute->id }}][text]" maxlength="255"
                                value="{{ old("info.{$attribute->id}.text", $row?->value_text) }}"
                                class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                        @endif

                        @error("info.{$attribute->id}.text")
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <button type="submit" onclick="submitForm(this, 'در حال ذخیره...')"
                class="px-6 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
                ذخیره مشخصات
            </button>
        </form>
    @endif
</section>

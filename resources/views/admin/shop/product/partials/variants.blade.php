{{-- تنوع‌ها (حجم، بسته‌بندی، ...): تولید خودکار ترکیب‌ها + ویرایش قیمت و موجودی هر ترکیب. منطق توی ProductService --}}
<section id="variants" class="bg-gray-50 rounded-2xl p-5 space-y-6">
    <div>
        <h2 class="font-bold text-lg mb-1">تنوع‌ها</h2>

        @unless ($product->has_variants)
            <p class="text-sm text-gray-500">
                این محصول ساده است. برای استفاده از تنوع، در فرم بالا گزینه‌ی «محصول تنوع دارد؟» را روی «بله» بگذارید و ذخیره کنید.
            </p>
        @endunless
    </div>

    @if ($product->has_variants)

        {{-- ۱) تولید ترکیب‌ها --}}
        <div class="bg-white border border-gray-100 rounded-2xl p-4">
            <h3 class="font-bold mb-1">تولید ترکیب‌ها</h3>
            <p class="text-sm text-gray-500 mb-4">
                مقدارهایی را که این محصول دارد انتخاب کنید؛ همه‌ی ترکیب‌های ممکن ساخته می‌شود و ترکیب‌های موجود دست‌نخورده می‌مانند.
                همه‌ی ترکیب‌های یک محصول باید از یک مجموعه‌ی ثابت ویژگی (مثلاً حجم + بسته‌بندی) باشند.
            </p>

            @if ($variantAttributes->filter(fn ($attribute) => $attribute->values->isNotEmpty())->isEmpty())
                <p class="text-sm text-gray-500">
                    هنوز ویژگی انتخابی‌ای با مقدار تعریف نشده است.
                    <a href="{{ route('admin.shop.attributes.index') }}" class="text-blue-600 hover:underline">ویژگی بسازید</a>
                </p>
            @else
                <form action="{{ route('admin.shop.products.variants.generate', $product->id) }}" method="POST" class="space-y-4">
                    @csrf

                    @foreach ($variantAttributes as $attribute)
                        @continue($attribute->values->isEmpty())

                        <fieldset>
                            <legend class="font-semibold text-sm mb-2">{{ $attribute->name }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($attribute->values as $value)
                                    <label class="flex items-center gap-2 bg-gray-50 border border-gray-100 rounded-xl px-3 py-1.5 cursor-pointer text-sm">
                                        <input type="checkbox" name="attribute_values[{{ $attribute->id }}][]" value="{{ $value->id }}"
                                            @checked(in_array($value->id, array_map('intval', (array) old("attribute_values.{$attribute->id}", [])), true) || (old('attribute_values') === null && in_array($value->id, $usedValueIds, true)))>
                                        {{ $value->value }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="default_price" class="block mb-1 font-semibold text-sm">قیمت پیش‌فرض ترکیب‌های تازه (تومان)</label>
                            <input type="text" id="default_price" name="default_price" inputmode="numeric" value="{{ old('default_price') }}"
                                class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                            <p class="text-gray-500 text-xs mt-1">خالی بگذارید تا ترکیب‌ها غیرفعال ساخته شوند و بعداً قیمت‌گذاری کنید.</p>
                            @error('default_price')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="default_stock" class="block mb-1 font-semibold text-sm">موجودی پیش‌فرض ترکیب‌های تازه</label>
                            <input type="text" id="default_stock" name="default_stock" inputmode="numeric" value="{{ old('default_stock', 0) }}"
                                class="w-full border rounded-lg px-3 py-2 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                            @error('default_stock')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @error('attribute_values')
                        <p class="text-red-600 text-sm">{{ $message }}</p>
                    @enderror

                    <button type="submit" onclick="submitForm(this, 'در حال ساخت...')"
                        class="px-6 py-2 bg-emerald-600 text-white rounded-xl shadow hover:bg-emerald-700 cursor-pointer">
                        تولید ترکیب‌ها
                    </button>
                </form>
            @endif
        </div>

        {{-- ۲) ویرایش ترکیب‌ها --}}
        @if ($product->variants->isEmpty())
            <p class="text-sm text-gray-500">هنوز ترکیبی ساخته نشده است.</p>
        @else
            <form action="{{ route('admin.shop.products.variants.update', $product->id) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="overflow-x-auto bg-white border border-gray-100 rounded-2xl">
                    <table class="w-full text-sm border-collapse">
                        <thead class="bg-gray-100 text-right">
                            <tr>
                                <th class="p-3">ترکیب</th>
                                <th class="p-3">قیمت (تومان)</th>
                                <th class="p-3">قیمت با تخفیف</th>
                                <th class="p-3">موجودی</th>
                                <th class="p-3">SKU</th>
                                <th class="p-3">تصویر</th>
                                <th class="p-3">فعال</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($product->variants as $variant)
                                @php $id = $variant->id; @endphp
                                <tr class="border-b border-gray-100 align-top">
                                    <td class="p-3 font-bold whitespace-nowrap">{{ $variant->title }}</td>

                                    <td class="p-3">
                                        <input type="text" inputmode="numeric" name="variants[{{ $id }}][price]" value="{{ old("variants.$id.price", $variant->price) }}"
                                            aria-label="قیمت {{ $variant->title }}" class="w-32 border rounded-lg px-2 py-1 border-gray-200 focus:outline-none focus:border-blue-400">
                                        @error("variants.$id.price")
                                            <p class="text-red-600 text-xs mt-1 w-32">{{ $message }}</p>
                                        @enderror
                                    </td>

                                    <td class="p-3">
                                        <input type="text" inputmode="numeric" name="variants[{{ $id }}][sale_price]" value="{{ old("variants.$id.sale_price", $variant->sale_price) }}"
                                            aria-label="قیمت با تخفیف {{ $variant->title }}" class="w-32 border rounded-lg px-2 py-1 border-gray-200 focus:outline-none focus:border-blue-400">
                                        @error("variants.$id.sale_price")
                                            <p class="text-red-600 text-xs mt-1 w-32">{{ $message }}</p>
                                        @enderror
                                    </td>

                                    <td class="p-3">
                                        <input type="text" inputmode="numeric" name="variants[{{ $id }}][stock]" value="{{ old("variants.$id.stock", $variant->stock) }}"
                                            aria-label="موجودی {{ $variant->title }}" class="w-24 border rounded-lg px-2 py-1 border-gray-200 focus:outline-none focus:border-blue-400">
                                        @if ($variant->reserved > 0)
                                            <p class="text-xs text-gray-500 mt-1">رزرو: {{ $variant->reserved }}</p>
                                        @endif
                                        @error("variants.$id.stock")
                                            <p class="text-red-600 text-xs mt-1 w-24">{{ $message }}</p>
                                        @enderror
                                    </td>

                                    <td class="p-3">
                                        <input type="text" name="variants[{{ $id }}][sku]" value="{{ old("variants.$id.sku", $variant->sku) }}" maxlength="64" dir="ltr"
                                            aria-label="SKU {{ $variant->title }}" class="w-32 border rounded-lg px-2 py-1 border-gray-200 focus:outline-none focus:border-blue-400">
                                        @error("variants.$id.sku")
                                            <p class="text-red-600 text-xs mt-1 w-32">{{ $message }}</p>
                                        @enderror
                                    </td>

                                    <td class="p-3">
                                        <select name="variants[{{ $id }}][image_id]" aria-label="تصویر {{ $variant->title }}"
                                            class="w-36 border rounded-lg px-2 py-1 bg-white border-gray-200 focus:outline-none focus:border-blue-400">
                                            <option value="">تصویر محصول</option>
                                            @foreach ($product->images as $image)
                                                <option value="{{ $image->id }}" @selected((int) old("variants.$id.image_id", $variant->image_id) === $image->id)>
                                                    تصویر {{ $loop->iteration }}{{ $image->is_main ? ' (اصلی)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td class="p-3">
                                        <input type="hidden" name="variants[{{ $id }}][is_active]" value="0">
                                        <input type="checkbox" name="variants[{{ $id }}][is_active]" value="1" class="w-4 h-4"
                                            aria-label="فعال بودن {{ $variant->title }}" @checked((bool) old("variants.$id.is_active", $variant->is_active))>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="text-xs text-gray-500">
                    ترکیبِ غیرفعال برای مشتری نمایش داده نمی‌شود. تغییر موجودی در تاریخچه‌ی موجودی ثبت می‌شود و نمی‌تواند کمتر از تعداد رزروشده باشد.
                </p>

                <button type="submit" onclick="submitForm(this, 'در حال ذخیره...')"
                    class="px-6 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
                    ذخیره تنوع‌ها
                </button>
            </form>
        @endif
    @endif
</section>

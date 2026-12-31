{{-- گالری تصاویر محصول. ارسال‌ها فرم‌های ساده‌ی POST هستن (بدون JS)؛ منطق توی ProductImageService --}}
<section id="images" class="bg-gray-50 rounded-2xl p-5">
    <h2 class="font-bold text-lg mb-1">تصاویر محصول</h2>
    <p class="text-sm text-gray-500 mb-4">
        حداکثر {{ config('shop.images.max_per_product') }} تصویر؛ فرمت‌های مجاز {{ strtoupper(implode('، ', config('shop.images.mimes'))) }}،
        حداکثر {{ round(config('shop.images.max_kb') / 1024, 1) }} مگابایت برای هر تصویر.
        تصویر اصلی در لیست محصولات و کارت‌ها نمایش داده می‌شود؛ بقیه در گالری صفحه‌ی محصول.
    </p>

    <form action="{{ route('admin.shop.products.images.store', $product->id) }}" method="POST" enctype="multipart/form-data"
        class="flex flex-wrap items-center gap-3 mb-5">
        @csrf
        <input type="file" name="images[]" multiple required accept="image/*"
            class="text-sm bg-white border border-gray-200 rounded-xl px-3 py-2">
        <button type="submit" onclick="submitForm(this, 'در حال آپلود...')"
            class="px-5 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
            آپلود تصاویر
        </button>
    </form>

    @error('images')
        <p class="text-red-600 text-sm mb-3">{{ $message }}</p>
    @enderror
    @error('images.*')
        <p class="text-red-600 text-sm mb-3">{{ $message }}</p>
    @enderror

    @if ($product->images->isEmpty())
        <p class="text-sm text-gray-500">هنوز تصویری آپلود نشده است؛ تا آن موقع تصویر پیش‌فرض نمایش داده می‌شود.</p>
    @else
        <ul class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach ($product->images as $image)
                <li class="bg-white border {{ $image->is_main ? 'border-emerald-300' : 'border-gray-100' }} rounded-2xl p-3 flex flex-col gap-2">
                    <div class="relative">
                        <img src="{{ $image->thumb_url }}" alt="{{ $image->alt }}" loading="lazy"
                            class="w-full aspect-square object-cover rounded-xl bg-gray-50">
                        @if ($image->is_main)
                            <span class="absolute top-2 right-2 text-xs font-bold bg-emerald-600 text-white rounded-full px-2 py-0.5">اصلی</span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @unless ($image->is_main)
                            <form action="{{ route('admin.shop.products.images.main', [$product->id, $image->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="text-emerald-700 hover:text-emerald-900 cursor-pointer">انتخاب به‌عنوان اصلی</button>
                            </form>
                        @endunless

                        <div class="flex items-center gap-2 mr-auto">
                            @unless ($loop->first)
                                <form action="{{ route('admin.shop.products.images.move', [$product->id, $image->id]) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="direction" value="{{ \App\Enums\Shop\MoveDirection::Up->value }}">
                                    <button type="submit" title="یک جایگاه به قبل" aria-label="یک جایگاه به قبل"
                                        class="text-gray-500 hover:text-gray-800 cursor-pointer"><i class="fa fa-arrow-right" aria-hidden="true"></i></button>
                                </form>
                            @endunless

                            @unless ($loop->last)
                                <form action="{{ route('admin.shop.products.images.move', [$product->id, $image->id]) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="direction" value="{{ \App\Enums\Shop\MoveDirection::Down->value }}">
                                    <button type="submit" title="یک جایگاه به بعد" aria-label="یک جایگاه به بعد"
                                        class="text-gray-500 hover:text-gray-800 cursor-pointer"><i class="fa fa-arrow-left" aria-hidden="true"></i></button>
                                </form>
                            @endunless

                            <form action="{{ route('admin.shop.products.images.destroy', [$product->id, $image->id]) }}" method="POST"
                                onsubmit="return confirm('این تصویر حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="حذف تصویر" aria-label="حذف تصویر"
                                    class="text-red-500 hover:text-red-800 cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

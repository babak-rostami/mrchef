{{-- for use this slider --}}
{{-- @import "../../bslider/index.css"; --}}
{{-- import '../../component/bslider/index' --}}

@props(['categories' => [], 'route'])

@if ($route)
    <nav aria-label="دسته‌بندی غذاها">
        <ul class="bslider md:pb-4" id="category-slider">
            @foreach ($categories as $category)
                <li class="bslider-item category-slider-item cursor-pointer rounded-2xl ml-8 bg-white p-4
                                        hover:-translate-y-4 transition-all duration-300 ease-out">
                    <a href="{{ route($route, $category->slug) }}">
                        <div class="flex flex-col items-center">
                            <img loading="lazy" class="w-16 h-16 md:w-24 md:h-24 object-contain" src="{{ $category->thumb_url }}"
                                alt="دسته‌بندی {{ $category->name }}">
                            <span class="font-bold mt-4 text-gray-500">{{ $category->name }}</span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
@extends('layouts.app')

@section('title', $recipe->title)
@section('meta_description', \Illuminate\Support\Str::limit($recipe->description, 155))
@section('og_type', 'article')
@section('og_image', $recipe->image_url)

@push('styles')
    @vite(['resources/css/frontend/recipe/show.css'])
@endpush

@section('content')

    {{-- category_id nullable ئه و با حذف دسته‌بندی null میشه؛ قبلاً
    $recipe->category->slug روی چنین رسپی‌ای کل صفحه رو با خطای ۵۰۰ می‌ترکوند --}}
    @php
        $breadcrumbParents = [['url' => route('recipes.index'), 'title' => 'رسپی ها']];

        if ($recipe->category) {
            $breadcrumbParents[] = [
                'url' => route('recipes.index', $recipe->category->slug),
                'title' => $recipe->category->name,
            ];
        }
    @endphp

    <x-partials.breadcrumb panel="user" page="{{ $recipe->title }}" :parents="$breadcrumbParents" />

    <!-- container -->
    <div class="px-3 md:p-0 md:mx-8 lg:mx-44">

        {{-- category slider --}}
        <x-category.category-slider :categories="$categories" route="recipes.index" />

        <article>

            @if ($recipe->aparat_url)
                <section class="border-b border-slate-200 p-6 sm:p-8">
                    <div class="overflow-hidden rounded-2xl border border-slate-200 shadow-sm">
                        <div class="aspect-video">
                            {!! $recipe->aparat_url !!}
                        </div>
                    </div>
                </section>
            @else
                <div class="flex mt-8 justify-center">
                    <img loading="lazy" src="{{ $recipe->image_url }}" alt="{{ $recipe->title }}"
                        class="w-[500px] max-w-full h-auto rounded-2xl hover:scale-105 duration-300">
                </div>
            @endif

            <h1 class="text-2xl font-extrabold mt-8 mb-2">{{ $recipe->title }}</h1>
            <p class="whitespace-pre-line">{{ $recipe->description }}</p>

            @include('frontend.recipes.parts.ingredients')

            {{-- dl/dt/dd برای جفت‌های برچسب/مقدار، معنایی‌ترین تگ HTML برای این نوع داده‌ست --}}
            @include('frontend.recipes.parts.times')

            @if ($recipe->aparat_url)
                <div class="flex mt-8 justify-center">
                    <img loading="lazy" src="{{ $recipe->image_url }}" alt="{{ $recipe->title }}"
                        class="w-[500px] max-w-full h-auto rounded-2xl hover:scale-105 duration-300">
                </div>
            @endif

            <section class="mt-8">
                <div id="recipe-body">
                    {!! $recipe->body !!}
                </div>
            </section>

        </article>

        <x-comment.section page="recipe" :object="$recipe" :comments="$comments" :has_more_comments="$hasMoreComments" />

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/frontend/recipe/show.js'])
@endpush

@push('schema')
    <x-schema-tag :data="$recipeSchema" />
@endpush
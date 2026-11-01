<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
    xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    @foreach ($recipes as $recipe)
        <url>
            <loc>{{ route('recipes.show', $recipe->slug) }}</loc>
            <lastmod>{{ $recipe->updated_at->toAtomString() }}</lastmod>
            <changefreq>monthly</changefreq>
            <priority>0.8</priority>
            {{-- بخش مربوط به تصویر --}}

            <image:image>
                <image:loc>{{ $recipe->image_url }}</image:loc>
                <image:title>{{ $recipe->title }}</image:title>
                @if($recipe->description)
                    <image:caption>{{ Str::limit($recipe->description, 100) }}</image:caption>
                @endif
            </image:image>
        </url>
    @endforeach
</urlset>
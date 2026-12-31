{{-- محتوای ساخته‌شده با CKEditor؛ در جای استفاده با {!! !!} پاس داده میشه (محتوای ادمینه، مثل بدنه‌ی رسپی) (توضیح محصول، متن سئوی دسته). ظاهر ساده‌ی لیست‌ها و تیترها بعد از reset تیلویند. --}}
<div {{ $attributes->class([
    'leading-8 text-stone-700 break-words',
    '[&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:font-black [&_h2]:text-stone-900',
    '[&_h3]:mt-5 [&_h3]:mb-2 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-stone-900',
    '[&_p]:my-3 [&_ul]:my-3 [&_ul]:list-disc [&_ul]:pr-6 [&_ol]:my-3 [&_ol]:list-decimal [&_ol]:pr-6',
    '[&_a]:text-emerald-700 [&_a]:underline [&_blockquote]:my-3 [&_blockquote]:border-r-4 [&_blockquote]:border-emerald-500 [&_blockquote]:pr-4',
    '[&_img]:my-4 [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-2xl [&_table]:my-4 [&_table]:w-full [&_td]:border [&_td]:border-stone-200 [&_td]:p-2 [&_th]:border [&_th]:border-stone-200 [&_th]:p-2',
]) }}>
    {{ $slot }}
</div>

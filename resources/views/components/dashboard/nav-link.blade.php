@props(['route', 'icon'])

{{-- لینک منوی داشبورد؛ صفحه‌ی فعال با request()->routeIs مشخص میشه --}}
<a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
    @class([
        'flex items-center gap-2 px-4 py-2.5 rounded-2xl text-sm font-medium whitespace-nowrap transition',
        'bg-emerald-600 text-white' => request()->routeIs($route),
        'bg-gray-50 text-gray-600 hover:bg-gray-100 hover:text-emerald-700' => !request()->routeIs($route),
    ])>
    <i class="fa {{ $icon }}" aria-hidden="true"></i>
    <span>{{ $slot }}</span>
</a>

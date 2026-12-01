{{-- لینک منوی داشبورد. استفاده: <x-dashboard.nav-link route="dashboard.index"
    icon="fa-house">داشبورد</x-dashboard.nav-link> --}}
@props(['route', 'icon' => 'fa-circle'])

@php
    $active = request()->routeIs($route);
@endphp

<a href="{{ route($route) }}" @if ($active) aria-current="page" @endif {{ $attributes->class([
    'group shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-medium whitespace-nowrap border transition',
    'bg-emerald-50 text-emerald-700 border-emerald-100' => $active,
    'bg-white md:bg-transparent text-gray-600 border-gray-100 md:border-transparent hover:bg-gray-50 hover:text-gray-900' => !$active,
]) }}>
    <span aria-hidden="true"
        class="w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-sm transition {{ $active ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30' : 'bg-gray-100 text-gray-500 group-hover:bg-emerald-50 group-hover:text-emerald-600' }}">
        <i class="fa {{ $icon }}"></i>
    </span>
    <span>{{ $slot }}</span>
</a>
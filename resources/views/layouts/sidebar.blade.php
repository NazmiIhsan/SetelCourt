@php
    $isAdmin = auth()->user()->hasRole('super_admin');
    $tenant = auth()->user()->tenant;

    $icons = [
        'home' => 'M3 11l9-8 9 8M5 9.5V21h14V9.5',
        'building' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6',
        'users' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M22 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8',
        'calendar' => 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z',
        'court' => 'M4 4h16v16H4zM4 12h16M12 4v16',
        'sliders' => 'M4 6h10M18 6h2M4 12h2M10 12h10M4 18h10M18 18h2M16 4v4M8 10v4M16 16v4',
        'card' => 'M3 6h18v12H3zM3 10h18M7 15h4',
    ];

    // [route, active pattern, label, icon]
    $links = $isAdmin ? [
        ['admin.venues', 'admin.venues*', 'Venues', 'building'],
        ['admin.users', 'admin.users*', 'Users', 'users'],
        ['admin.bookings', 'admin.bookings*', 'Bookings', 'calendar'],
        ['admin.settings', 'admin.settings*', 'Platform', 'sliders'],
    ] : [
        ['dashboard', 'dashboard', 'Dashboard', 'home'],
        ['bookings.index', 'bookings.*', 'Bookings', 'calendar'],
        ['courts.index', 'courts.*', 'Courts', 'court'],
        ['settings.edit', 'settings.*', 'Settings', 'sliders'],
        ['billing', 'billing', 'Billing', 'card'],
    ];

    $title = $isAdmin ? 'SetelCourt' : ($tenant?->name ?? 'SetelCourt');
@endphp

{{-- Mobile top strip --}}
<div class="lg:hidden flex items-center justify-between bg-gray-900 text-white px-4 py-2">
    <span class="font-semibold truncate">{{ $title }}{{ $isAdmin ? ' Admin' : '' }}</span>
    <button type="button" @click="open = !open" class="p-1" aria-label="Toggle menu" :aria-expanded="open">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
</div>

<aside :class="{ 'max-lg:hidden': !open }" class="max-lg:hidden lg:flex lg:flex-col lg:sticky lg:top-0 lg:h-screen w-full lg:w-48 shrink-0 bg-gray-900 text-gray-300">
    <div class="hidden lg:block px-4 py-3 text-white font-semibold border-b border-gray-800">
        <div class="truncate" title="{{ $title }}">{{ $title }}</div>
        <div class="text-xs font-normal text-gray-500">{{ $isAdmin ? 'Admin' : 'SetelCourt' }}</div>
    </div>

    <nav class="flex-1 p-2 space-y-0.5">
        @foreach ($links as [$route, $pattern, $label, $icon])
            <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
               class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm {{ request()->routeIs($pattern) ? 'bg-indigo-600 text-white' : 'hover:bg-gray-800 hover:text-white' }}">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $icons[$icon] }}"/></svg>
                {{ $label }}
            </a>
        @endforeach

        @if (! $isAdmin && $tenant)
            <a href="{{ route('public.venue', $tenant->slug) }}" class="mt-3 flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-gray-400 hover:bg-gray-800 hover:text-white">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 4h6v6M20 4l-9 9M10 6H5v13h13v-5"/></svg>
                Booking page
            </a>
        @endif
    </nav>

    <div class="p-2 border-t border-gray-800 text-sm">
        <a href="{{ route('profile.edit') }}" class="block rounded-md px-2 py-1.5 hover:bg-gray-800">
            <div class="text-white truncate">{{ auth()->user()->name }}</div>
            <div class="text-xs text-gray-500 truncate">{{ auth()->user()->email }}</div>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="w-full text-left rounded-md px-2 py-1.5 hover:bg-gray-800 hover:text-white">Log out</button>
        </form>
    </div>
</aside>

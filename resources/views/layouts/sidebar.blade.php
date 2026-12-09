@php
    $isAdmin = auth()->user()->hasRole('super_admin');
    $tenant = auth()->user()->tenant;

    // [route, active pattern, label, icon]
    $links = $isAdmin ? [
        ['admin.venues', 'admin.venues*', 'Venues', 'building'],
        ['admin.users', 'admin.users*', 'Users', 'people'],
        ['admin.bookings', 'admin.bookings*', 'Bookings', 'calendar3'],
        ['admin.settings', 'admin.settings*', 'Platform', 'sliders'],
    ] : [
        ['dashboard', 'dashboard', 'Dashboard', 'speedometer2'],
        ['bookings.index', 'bookings.*', 'Bookings', 'calendar3'],
        ['courts.index', 'courts.*', 'Courts', 'grid-1x2'],
        ['settings.edit', 'settings.*', 'Settings', 'sliders'],
        ['billing', 'billing', 'Billing', 'credit-card'],
    ];

    $name = $isAdmin ? 'SetelCourt Admin' : ($tenant?->name ?? 'SetelCourt');
@endphp

<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route($links[0][0]) }}" class="brand-link" title="{{ $name }}">
            <span class="brand-text fw-semibold text-truncate">{{ $name }}</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav>
            <ul class="nav sidebar-menu flex-column">
                @foreach ($links as [$route, $pattern, $label, $icon])
                    <li class="nav-item">
                        <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                            <i class="nav-icon bi bi-{{ $icon }}"></i><p>{{ $label }}</p>
                        </a>
                    </li>
                @endforeach

                @if (! $isAdmin && $tenant)
                    <li class="nav-item">
                        <a href="{{ route('public.venue', $tenant->slug) }}" class="nav-link"><i class="nav-icon bi bi-box-arrow-up-right"></i><p>Booking page</p></a>
                    </li>
                @endif

                <li class="nav-header text-truncate">{{ auth()->user()->email }}</li>
                <li class="nav-item">
                    <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"><i class="nav-icon bi bi-person-circle"></i><p>Profile</p></a>
                </li>
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-link w-100 border-0 bg-transparent text-start"><i class="nav-icon bi bi-box-arrow-right"></i><p>Log out</p></button>
                    </form>
                </li>
            </ul>
        </nav>
    </div>
</aside>

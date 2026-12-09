@php
    $isAdmin = auth()->user()->hasRole('super_admin');
    $tenant = auth()->user()->tenant;

    // [route, active pattern, label, icon]
    $links = $isAdmin ? [
        ['admin.venues', 'admin.venues*', 'Venues', 'building'],
        ['checkin.index', 'checkin.*', 'Check-in', 'qr-code-scan'],
        ['admin.users', 'admin.users*', 'Users', 'people'],
        ['admin.bookings', 'admin.bookings*', 'Bookings', 'calendar3'],
        ['admin.settings', 'admin.settings*', 'Platform', 'sliders'],
    ] : [
        ['dashboard', 'dashboard', 'Dashboard', 'speedometer2'],
        ['checkin.index', 'checkin.*', 'Check-in', 'qr-code-scan'],
        ['bookings.index', 'bookings.*', 'Bookings', 'calendar3'],
        ['courts.index', 'courts.*', 'Courts', 'grid-1x2'],
        ['settings.edit', 'settings.*', 'Settings', 'sliders'],
        ['billing', 'billing', 'Billing', 'credit-card'],
    ];

    $name = $isAdmin ? 'SetelCourt Admin' : ($tenant?->name ?? 'SetelCourt');
    $initial = Str::upper(Str::substr(auth()->user()->name, 0, 1));
@endphp

<aside class="navbar navbar-vertical navbar-expand-lg">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="navbar-brand mw-100">
            <a href="{{ route($links[0][0]) }}" class="d-flex align-items-center gap-2 text-reset text-decoration-none" title="{{ $name }}">
                <span class="avatar avatar-sm bg-primary text-primary-fg flex-shrink-0"><i class="bi bi-grid-1x2-fill"></i></span>
                <span class="fs-4 lh-sm text-wrap text-start" style="max-width: 8.5rem">{{ $name }}</span>
            </a>
        </div>

        <div class="collapse navbar-collapse" id="sidebar-menu">
            <ul class="navbar-nav pt-lg-2">
                @foreach ($links as [$route, $pattern, $label, $icon])
                    <li class="nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                        <a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                            <span class="nav-link-icon"><i class="bi bi-{{ $icon }}"></i></span><span class="nav-link-title">{{ $label }}</span>
                        </a>
                    </li>
                @endforeach

                @if (! $isAdmin && $tenant)
                    <li class="nav-item">
                        <a href="{{ route('public.venue', $tenant->slug) }}" class="nav-link">
                            <span class="nav-link-icon"><i class="bi bi-box-arrow-up-right"></i></span><span class="nav-link-title">Booking page</span>
                        </a>
                    </li>
                @endif
            </ul>

            <div class="mt-lg-auto border-top py-2">
                <a href="{{ route('profile.edit') }}" class="d-flex align-items-center gap-2 px-3 py-2 text-reset text-decoration-none">
                    <span class="avatar avatar-sm flex-shrink-0">{{ $initial }}</span>
                    <span class="overflow-hidden">
                        <span class="d-block text-truncate">{{ auth()->user()->name }}</span>
                        <span class="d-block text-truncate small text-secondary">{{ auth()->user()->email }}</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="px-3">
                    @csrf
                    <button class="btn btn-ghost-secondary btn-sm w-100 justify-content-start"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                </form>
            </div>
        </div>
    </div>
</aside>

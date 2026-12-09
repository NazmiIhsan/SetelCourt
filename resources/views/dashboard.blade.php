<x-app-layout>
    <x-slot name="title">{{ $tenant?->name ?? 'Dashboard' }}</x-slot>

    @if (! $tenant)
        <div class="card"><div class="card-body text-secondary">This account isn't linked to a venue yet.</div></div>
    @else
        @if (! is_null($trialDaysLeft))
            <div class="alert alert-info py-2 d-flex justify-content-between align-items-center">
                <span>Free trial: {{ $trialDaysLeft }} {{ Str::plural('day', $trialDaysLeft) }} left.</span>
                <a href="{{ route('billing') }}" class="alert-link">Choose a plan</a>
            </div>
        @endif

        @if ($courts->isEmpty())
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title">Get started</h3></div>
                <div class="card-body">
                    <ol class="mb-0">
                        <li><a href="{{ route('courts.index') }}">Add your courts</a> and hourly rates</li>
                        <li><a href="{{ route('settings.edit') }}">Set your opening hours</a></li>
                        <li>Share your booking page with players</li>
                    </ol>
                </div>
            </div>
        @endif

        <div class="row g-2">
            <div class="col-6 col-lg-4 col-xxl-2"><x-stat label="Today's bookings" :value="$todays->count()" icon="calendar-check" /></div>
            <div class="col-6 col-lg-4 col-xxl-2"><x-stat label="Court usage today" :value="$utilization . '%'" icon="pie-chart" color="info" /></div>
            <div class="col-6 col-lg-4 col-xxl-2"><x-stat label="Upcoming bookings" :value="$upcomingCount" icon="clock" color="secondary" /></div>
            <div class="col-6 col-lg-4 col-xxl-2"><x-stat label="Revenue today" :value="'RM ' . number_format($revenueToday / 100, 2)" icon="cash" color="success" /></div>
            <div class="col-6 col-lg-4 col-xxl-2"><x-stat label="Revenue this week" :value="'RM ' . number_format($revenueWeek / 100, 2)" icon="graph-up" color="success" /></div>
            <div class="col-6 col-lg-4 col-xxl-2">
                <x-stat label="Revenue this month" :value="'RM ' . number_format($revenueMonth / 100, 2)" icon="wallet2" color="success">
                    <small>RM {{ number_format($receivedMonth / 100, 2) }} received so far</small>
                </x-stat>
            </div>
        </div>

        <div class="row g-2">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Today · {{ today()->format('l, j F') }}</h3>
                        <div class="card-tools"><a href="{{ route('bookings.index') }}">Manage bookings</a></div>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th class="ps-3">Time</th><th>Court</th><th class="pe-3">Customer</th></tr></thead>
                            <tbody>
                            @forelse ($todays as $b)
                                <tr>
                                    <td class="ps-3 text-nowrap">{{ $b->starts_at->format('g:i A') }}–{{ $b->ends_at->format('g:i A') }}</td>
                                    <td>{{ $b->court->name }}</td>
                                    <td class="pe-3">{{ $b->customer_name }} @if ($b->source === 'online')<span class="badge text-bg-primary">online</span>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="ps-3 text-secondary">No bookings today.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Your booking page</h3></div>
                    <div class="card-body">
                        <div class="input-group input-group-sm">
                            <input readonly value="{{ route('public.venue', $tenant->slug) }}" onclick="this.select()" class="form-control" aria-label="Booking page link">
                            <a class="btn btn-primary" href="{{ route('public.venue', $tenant->slug) }}">Open page</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Next 7 days</h3></div>
                    <div class="card-body">
                        @foreach ($week as $d)
                            <div class="d-flex align-items-center gap-2 small mb-1">
                                <div class="text-secondary" style="width:3.5rem">{{ $d['day']->isToday() ? 'Today' : $d['day']->format('D j') }}</div>
                                <div class="progress flex-grow-1" style="height:.75rem"><div class="progress-bar" style="width: {{ $d['count'] / $weekMax * 100 }}%"></div></div>
                                <div class="text-end" style="width:1.5rem">{{ $d['count'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Latest online bookings</h3></div>
                    <ul class="list-group list-group-flush">
                        @forelse ($recentOnline as $b)
                            <li class="list-group-item py-1">{{ $b->customer_name }}<div class="small text-secondary">{{ $b->court->name }} · {{ $b->starts_at->format('D j M, g:i A') }}</div></li>
                        @empty
                            <li class="list-group-item py-1 text-secondary">None yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif
</x-app-layout>

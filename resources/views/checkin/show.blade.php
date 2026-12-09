<x-app-layout>
    <x-slot name="title">Check-in</x-slot>
    <x-slot name="actions"><a href="{{ route('checkin.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-qr-code-scan me-2"></i>Scan another</a></x-slot>

    <div class="card">
        <div class="card-status-top bg-{{ $booking->checked_in_at || ! $problem ? 'success' : 'danger' }}"></div>
        <div class="card-body">
            @if ($problem)
                <div class="alert alert-{{ $booking->checked_in_at ? 'warning' : 'danger' }} py-2">{{ $problem }}</div>
            @endif

            <h2 class="mb-1">{{ $booking->customer_name }}</h2>
            <div class="text-secondary mb-3">{{ $booking->customer_phone }}</div>

            <dl class="row mb-0">
                <dt class="col-4 col-md-2">Court</dt><dd class="col-8 col-md-10">{{ $booking->court->name }} · {{ $booking->tenant->name }}</dd>
                <dt class="col-4 col-md-2">When</dt><dd class="col-8 col-md-10">{{ $booking->starts_at->format('l, j F, g:i A') }} – {{ $booking->ends_at->format('g:i A') }}</dd>
                <dt class="col-4 col-md-2">Payment</dt>
                <dd class="col-8 col-md-10">
                    @if ($booking->payment_status === 'paid')
                        <span class="badge bg-success-lt">Paid RM {{ number_format($booking->total_cents / 100, 2) }}</span>
                    @elseif ($booking->payment_status === 'unpaid' && $booking->status === 'confirmed')
                        <span class="badge bg-warning-lt">Collect RM {{ number_format($booking->total_cents / 100, 2) }}</span>
                    @else
                        <span class="badge bg-secondary-lt">{{ ucfirst($booking->payment_status) }}</span>
                    @endif
                </dd>
                <dt class="col-4 col-md-2">Code</dt><dd class="col-8 col-md-10 font-monospace">{{ $booking->checkin_code }}</dd>
            </dl>
        </div>
        <div class="card-footer d-flex gap-2">
            @unless ($problem)
                <form method="POST" action="{{ route('checkin.store', $booking->checkin_code) }}">@csrf<button class="btn btn-success">Check in</button></form>
            @endunless
            @if ($booking->payment_status === 'unpaid' && $booking->status === 'confirmed' && auth()->user()->tenant_id === $booking->tenant_id)
                <form method="POST" action="{{ route('bookings.paid', $booking) }}">@csrf @method('PATCH')<button class="btn btn-outline-success">Mark paid</button></form>
            @endif
        </div>
    </div>

    @include('checkin.timers')
</x-app-layout>

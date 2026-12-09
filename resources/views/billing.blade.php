<x-app-layout>
    <x-slot name="title">Billing</x-slot>
    <x-slot name="statusClass">alert-warning</x-slot>

    @if ($tenant)
        <p class="text-secondary mb-2">{{ $tenant->name }} · {{ ucfirst($tenant->subscription_status) }}
            @if ($tenant->subscription_status === 'trialing' && $tenant->trial_ends_at) · trial ends {{ $tenant->trial_ends_at->toFormattedDateString() }} @endif
        </p>
        <div class="row g-2">
            @foreach ($plans as $key => $plan)
                <div class="col-md">
                    <form method="POST" action="{{ route('billing.activate') }}" class="card h-100 text-center {{ $tenant->plan === $key ? 'card-primary card-outline' : '' }}">
                        @csrf <input type="hidden" name="plan" value="{{ $key }}">
                        <div class="card-body">
                            <h3 class="h5">{{ $plan['label'] }}</h3>
                            <div class="fs-3">RM {{ $plan['price_myr'] }}<span class="fs-6 text-secondary">/mo</span></div>
                            <p class="text-secondary">{{ $plan['max_courts'] ? "Up to {$plan['max_courts']} courts" : 'Unlimited courts' }}</p>
                            <button class="btn btn-primary btn-sm w-100">Choose</button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>

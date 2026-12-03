<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Billing</h2></x-slot>
    <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div class="text-amber-700">{{ session('status') }}</div>@endif
        @if ($tenant)
            <p class="text-gray-600">{{ $tenant->name }} · {{ ucfirst($tenant->subscription_status) }}
                @if ($tenant->subscription_status === 'trialing' && $tenant->trial_ends_at) · trial ends {{ $tenant->trial_ends_at->toFormattedDateString() }} @endif
            </p>
            <div class="grid grid-cols-3 gap-4">
                @foreach ($plans as $key => $plan)
                    <form method="POST" action="{{ route('billing.activate') }}" class="bg-white p-6 shadow-sm sm:rounded-lg {{ $tenant->plan === $key ? 'ring-2 ring-indigo-500' : '' }}">
                        @csrf <input type="hidden" name="plan" value="{{ $key }}">
                        <div class="font-semibold">{{ $plan['label'] }}</div>
                        <div class="text-2xl my-2">RM {{ $plan['price_myr'] }}<span class="text-sm text-gray-500">/mo</span></div>
                        <div class="text-sm text-gray-500 mb-4">{{ $plan['max_courts'] ? "Up to {$plan['max_courts']} courts" : 'Unlimited courts' }}</div>
                        <x-primary-button>Choose</x-primary-button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>

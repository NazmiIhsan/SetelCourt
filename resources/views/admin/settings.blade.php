<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Platform settings</h2></x-slot>
    <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))<div class="text-green-700 mb-4">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white p-6 shadow-sm sm:rounded-lg space-y-6">
            @csrf @method('PUT')
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <x-input-label for="trial_days" value="Trial length (days)" />
                    <x-text-input id="trial_days" name="trial_days" type="number" class="block mt-1 w-full" :value="old('trial_days', $trialDays)" required />
                    <x-input-error :messages="$errors->get('trial_days')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="opens_at" value="Default opens (hour)" />
                    <x-text-input id="opens_at" name="opens_at" type="number" class="block mt-1 w-full" :value="old('opens_at', $opensAt)" required />
                    <x-input-error :messages="$errors->get('opens_at')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="closes_at" value="Default closes (hour)" />
                    <x-text-input id="closes_at" name="closes_at" type="number" class="block mt-1 w-full" :value="old('closes_at', $closesAt)" required />
                    <x-input-error :messages="$errors->get('closes_at')" class="mt-1" />
                </div>
            </div>
            <div>
                <div class="font-medium mb-2">Plans</div>
                <div class="space-y-3">
                    @foreach ($plans as $key => $p)
                        <div class="grid grid-cols-3 gap-4 items-end">
                            <div class="pb-2">{{ $p['label'] }}</div>
                            <div>
                                <x-input-label :for="'price_'.$key" value="Price (RM / month)" />
                                <x-text-input :id="'price_'.$key" name="plans[{{ $key }}][price_myr]" type="number" min="0" class="block mt-1 w-full" :value="old('plans.'.$key.'.price_myr', $p['price_myr'])" required />
                                <x-input-error :messages="$errors->get('plans.'.$key.'.price_myr')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label :for="'max_'.$key" value="Max courts (blank = unlimited)" />
                                <x-text-input :id="'max_'.$key" name="plans[{{ $key }}][max_courts]" type="number" min="1" class="block mt-1 w-full" :value="old('plans.'.$key.'.max_courts', $p['max_courts'])" />
                                <x-input-error :messages="$errors->get('plans.'.$key.'.max_courts')" class="mt-1" />
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>

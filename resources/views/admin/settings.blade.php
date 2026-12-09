<x-app-layout>
    <x-slot name="title">Platform settings</x-slot>

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf @method('PUT')
        <div class="card">
            <div class="card-header"><h3 class="card-title">New venues</h3></div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-4"><x-field name="trial_days" label="Trial length (days)" type="number" :value="old('trial_days', $trialDays)" required /></div>
                    <div class="col-md-4"><x-field name="opens_at" label="Default opens (hour)" type="number" :value="old('opens_at', $opensAt)" required /></div>
                    <div class="col-md-4"><x-field name="closes_at" label="Default closes (hour)" type="number" :value="old('closes_at', $closesAt)" required /></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Plans</h3></div>
            <div class="card-body">
                @foreach ($plans as $key => $p)
                    <div class="row g-2 mb-2 align-items-start">
                        <div class="col-md-4 fw-semibold pt-md-4">{{ $p['label'] }}</div>
                        <div class="col-6 col-md-4">
                            <x-field :name="'plans[' . $key . '][price_myr]'" :id="'price_' . $key" :error-key="'plans.' . $key . '.price_myr'" label="Price (RM / month)" type="number" min="0" :value="old('plans.'.$key.'.price_myr', $p['price_myr'])" required />
                        </div>
                        <div class="col-6 col-md-4">
                            <x-field :name="'plans[' . $key . '][max_courts]'" :id="'max_' . $key" :error-key="'plans.' . $key . '.max_courts'" label="Max courts (blank = unlimited)" type="number" min="1" :value="old('plans.'.$key.'.max_courts', $p['max_courts'])" />
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="card-footer"><button class="btn btn-primary btn-sm">Save</button></div>
        </div>
    </form>
</x-app-layout>

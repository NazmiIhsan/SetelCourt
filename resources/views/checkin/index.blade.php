<x-app-layout>
    <x-slot name="title">Check-in</x-slot>

    @include('checkin.timers')

    <div class="row g-2">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Scan QR code</h3></div>
                <div class="card-body text-center">
                    <video id="scanner" class="w-100 rounded bg-dark d-none" style="max-height: 20rem" muted playsinline></video>
                    <p id="scanner-message" class="text-secondary" role="status">Point the camera at the player's QR code.</p>
                    <button type="button" id="scanner-start" class="btn btn-primary" data-url="{{ route('checkin.index') }}"><i class="bi bi-camera me-2"></i>Start camera</button>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <form method="GET" action="{{ route('checkin.index') }}" class="card">
                <div class="card-header"><h3 class="card-title">Or type the code</h3></div>
                <div class="card-body">
                    <div class="input-group">
                        <input name="code" class="form-control text-uppercase @error('code') is-invalid @enderror" placeholder="6-character code" aria-label="Check-in code" maxlength="6" autocomplete="off" required>
                        <button class="btn btn-primary">Find</button>
                    </div>
                    @error('code')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>
            </form>
        </div>
    </div>

    @vite('resources/js/scan.js')
</x-app-layout>

<form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

<form method="post" action="{{ route('profile.update') }}" class="card h-100">
    @csrf
    @method('patch')
    <div class="card-header"><h3 class="card-title">Profile information</h3></div>
    <div class="card-body">
        <div class="mb-2"><x-field name="name" label="Name" :value="old('name', $user->name)" required autocomplete="name" /></div>
        <x-field name="email" label="Email" type="email" :value="old('email', $user->email)" required autocomplete="username" />

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="small mt-2 mb-0">
                Your email address is unverified.
                <button form="send-verification" class="btn btn-link btn-sm p-0 align-baseline">Click here to re-send the verification email.</button>
            </p>
        @endif
    </div>
    <div class="card-footer"><button class="btn btn-primary btn-sm">Save</button></div>
</form>

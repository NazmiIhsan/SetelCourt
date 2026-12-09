<x-app-layout>
    <x-slot name="title">Profile</x-slot>

    <div class="row g-2">
        <div class="col-lg-6">@include('profile.partials.update-profile-information-form')</div>
        <div class="col-lg-6">@include('profile.partials.update-password-form')</div>
        <div class="col-12">@include('profile.partials.delete-user-form')</div>
    </div>
</x-app-layout>

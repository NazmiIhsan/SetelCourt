<form method="post" action="{{ route('password.update') }}" class="card h-100">
    @csrf
    @method('put')
    <div class="card-header"><h3 class="card-title">Update password</h3></div>
    <div class="card-body">
        <div class="mb-2"><x-field name="current_password" id="update_password_current_password" bag="updatePassword" label="Current password" type="password" autocomplete="current-password" /></div>
        <div class="mb-2"><x-field name="password" id="update_password_password" bag="updatePassword" label="New password" type="password" autocomplete="new-password" /></div>
        <x-field name="password_confirmation" id="update_password_password_confirmation" bag="updatePassword" label="Confirm password" type="password" autocomplete="new-password" />
    </div>
    <div class="card-footer"><button class="btn btn-primary btn-sm">Save</button></div>
</form>

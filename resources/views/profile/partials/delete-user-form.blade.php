<div class="card card-danger card-outline">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Deleting your account permanently removes it and its data.</span>
        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#confirm-user-deletion">Delete account</button>
    </div>
</div>

<div class="modal fade" id="confirm-user-deletion" tabindex="-1" aria-labelledby="confirm-user-deletion-title" aria-hidden="true" @if ($errors->userDeletion->isNotEmpty()) data-show @endif>
    <div class="modal-dialog">
        <form method="post" action="{{ route('profile.destroy') }}" class="modal-content">
            @csrf
            @method('delete')
            <div class="modal-header">
                <h2 class="modal-title h5" id="confirm-user-deletion-title">Are you sure you want to delete your account?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>This cannot be undone. Enter your password to confirm.</p>
                <x-field name="password" id="delete_password" bag="userDeletion" label="Password" type="password" />
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm">Delete account</button>
            </div>
        </form>
    </div>
</div>

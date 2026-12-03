<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email : Admin email address} {--name=Super Admin}';

    protected $description = 'Create (or promote) a platform super admin, prompting for the password';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $user = User::firstWhere('email', $email);

        if ($user && $user->tenant_id) {
            $this->error('That email belongs to a venue user. Use a separate email for the platform admin.');

            return self::FAILURE;
        }

        $password = $this->secret('Password');
        $v = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $this->secret('Confirm password')],
            ['email' => 'email', 'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()]]
        );
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }

        $user ??= new User(['email' => $email]);
        $user->forceFill(['name' => $this->option('name'), 'password' => $password, 'email_verified_at' => now()])->save();
        $user->assignRole(Role::findOrCreate('super_admin'));

        $this->info("Super admin ready: {$email}");

        return self::SUCCESS;
    }
}

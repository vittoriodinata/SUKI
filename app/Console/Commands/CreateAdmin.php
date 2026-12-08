<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';
    protected $description = 'Create or promote the initial SUKI administrator account';

    public function handle(): int
    {
        $name = env('ADMIN_NAME') ?: $this->ask('Administrator name');
        $email = mb_strtolower((string) (env('ADMIN_EMAIL') ?: $this->ask('Administrator email')));
        $user = User::where('email', $email)->first();

        if ($user) {
            if (! $user->isAdmin() && ! $this->confirm("Promote {$user->email} to administrator?")) {
                return self::FAILURE;
            }

            $user->update(['role' => User::ROLE_ADMIN, 'is_active' => true]);
            $this->components->info('Administrator access enabled for the existing account.');

            return self::SUCCESS;
        }

        $password = env('ADMIN_PASSWORD') ?: $this->secret('Choose an administrator password (minimum 12 characters)');
        $confirmation = env('ADMIN_PASSWORD') ?: $this->secret('Confirm administrator password');
        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(12)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->components->info('Administrator account created. Keep the password in your password manager.');

        return self::SUCCESS;
    }
}

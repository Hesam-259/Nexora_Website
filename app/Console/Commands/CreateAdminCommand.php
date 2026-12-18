<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'nexora:admin
        {email : Administrator email address}
        {--name= : Display name}
        {--password= : Password (omit to generate a strong random password)}
        {--role=super_admin : Role name to assign}';

    protected $description = 'Create a new administrator account securely, or promote an existing user';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email address.');

            return self::FAILURE;
        }

        $role = Role::where('name', $this->option('role'))->first();
        if (! $role) {
            $this->error('Role not found. Run `php artisan db:seed` first.');

            return self::FAILURE;
        }

        $password = $this->option('password');
        $generated = false;
        if (! $password) {
            $password = Str::password(16, true, true, false);
            $generated = true;
        }
        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->update([
                'name' => $this->option('name') ?: $user->name,
                'password' => Hash::make((string) $password),
                'status' => 'active',
            ]);
            $this->info("Existing user {$email} updated and promoted.");
        } else {
            $user = User::create([
                'name' => $this->option('name') ?: 'مدیر Nexora',
                'email' => $email,
                'password' => Hash::make((string) $password),
                'status' => 'active',
            ]);
            $this->info("Administrator {$email} created.");
        }
        $user->roles()->syncWithoutDetaching([$role->id]);

        if ($generated) {
            $this->warn('Generated password (store it now, it will not be shown again): '.$password);
        }
        $this->info('Role: '.$role->title);

        return self::SUCCESS;
    }
}

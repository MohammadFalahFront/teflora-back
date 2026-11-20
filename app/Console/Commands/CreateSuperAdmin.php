<?php

namespace App\Console\Commands;

use App\Services\UserService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Admin accounts are only created by a signed-in admin, so the first one
 * comes from here:  php artisan app:create-super-admin
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin {--name=} {--email=}';

    protected $description = 'Create a super admin account (asks for the password)';

    public function handle(UserService $users): int
    {
        $this->callSilent('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);

        $data = [
            'name' => $this->option('name') ?: $this->ask('Name'),
            'email' => $this->option('email') ?: $this->ask('Email'),
            'password' => $this->secret('Password (min 8 characters)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = $users->createSuperAdmin($data['name'], $data['email'], $data['password']);
        $this->info("Super admin created: {$user->email}");

        return self::SUCCESS;
    }
}

<?php

namespace Database\Seeders;

use App\Support\ActivityLogger;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        ActivityLogger::quietly(fn () => $this->call([
            RolePermissionSeeder::class,
        ]));
    }
}

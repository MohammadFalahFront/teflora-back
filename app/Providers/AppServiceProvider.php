<?php

namespace App\Providers;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // {guardian} in a route is a parent account; any other user id is a 404.
        Route::bind('guardian', fn (string $id) => User::where('type', UserType::Parent)->findOrFail($id));

        // The general manager may do everything, including permissions added after the roles were
        // last seeded on a server: without this, a new screen stays locked until the seeder runs.
        Gate::before(fn ($user) => $user instanceof User && $user->isSuperAdmin() ? true : null);
    }
}

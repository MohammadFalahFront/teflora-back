<?php

use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\SpecializationController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes — RESTful, no version prefix:  /api/{resource}[/{id}][/{action}]
|--------------------------------------------------------------------------
*/

// ---- Public ------------------------------------------------------------------

// ---- Auth --------------------------------------------------------------------
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// ---- Me (signed in) ----------------------------------------------------------
Route::middleware(['auth:sanctum', 'active'])->prefix('me')->group(function () {
    //
});

// ---- Admin -------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'active', 'user.type:admin,employee'])->prefix('admin')->group(function () {
    // Users
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.index');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create');
    Route::get('/users/{user}', [UserController::class, 'show'])->whereNumber('user')->middleware('permission:users.show');
    Route::patch('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->middleware('permission:users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->middleware('permission:users.delete');

    // Roles
    Route::get('/roles/options', [RoleController::class, 'options']);
    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.create');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->whereNumber('role')->middleware('permission:roles.show');
    Route::patch('/roles/{role}', [RoleController::class, 'update'])->whereNumber('role')->middleware('permission:roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->whereNumber('role')->middleware('permission:roles.delete');

    // Permissions
    Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('permission:permissions.index');

    // Specializations
    Route::get('/specializations/options', [SpecializationController::class, 'options']);
    Route::get('/specializations', [SpecializationController::class, 'index'])->middleware('permission:specializations.index');
    Route::post('/specializations', [SpecializationController::class, 'store'])->middleware('permission:specializations.create');
    Route::get('/specializations/{specialization}', [SpecializationController::class, 'show'])->whereNumber('specialization')->middleware('permission:specializations.show');
    Route::patch('/specializations/{specialization}', [SpecializationController::class, 'update'])->whereNumber('specialization')->middleware('permission:specializations.update');
    Route::delete('/specializations/{specialization}', [SpecializationController::class, 'destroy'])->whereNumber('specialization')->middleware('permission:specializations.delete');
});

Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});

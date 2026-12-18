<?php

namespace App\Services;

use App\Support\ActivityLogger;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\FamilyException;
use App\Exceptions\UserException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Accounts in the dashboard. The list covers employees and parents;
 * creating from here makes EMPLOYEE (staff) accounts only — parents sign up in the portal.
 * An "admin" is simply an employee whose roles carry admin permissions.
 *
 * @extends BaseService<User>
 */
class UserService extends BaseService
{
    protected string $model = User::class;

    protected array $with = ['roles', 'specialization'];

    protected array $searchable = ['name', 'email', 'phone'];

    protected array $filterable = ['status', 'type'];

    /** Create a staff (employee) account with its roles and specialization. */
    public function createEmployee(array $data, User $actor): User
    {
        $roleIds = $data['roles'] ?? [];
        $this->guardRoles($roleIds, $actor);

        return DB::transaction(function () use ($data, $roleIds) {
            $user = User::create([
                ...Arr::except($data, ['roles']),
                'type' => UserType::Employee,
                'status' => $data['status'] ?? UserStatus::Active,
            ]);
            $user->syncRoles(Role::whereIn('id', $roleIds)->get());
            ActivityLogger::attach($user, ['roles' => [[], $user->roles()->pluck('name')->sort()->values()->all()]]);

            return $this->show($user->refresh());
        });
    }

    /** The very first account, from the terminal (php artisan app:create-super-admin). */
    public function createSuperAdmin(string $name, string $email, string $password): User
    {
        return DB::transaction(function () use ($name, $email, $password) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'type' => UserType::Employee,
                'status' => UserStatus::Active,
            ]);
            $user->assignRole(Role::where('name', Role::SUPER_ADMIN)->where('guard_name', 'web')->firstOrFail());

            return $user;
        });
    }

    public function updateUser(User $user, array $data, User $actor): User
    {
        $this->guardManage($user, $actor);

        if ($user->is($actor) && isset($data['status']) && $data['status'] !== UserStatus::Active->value) {
            throw UserException::cannotDeactivateSelf();
        }

        $roleIds = $data['roles'] ?? null;
        if (! $user->type->isStaff() && ($roleIds !== null || array_key_exists('specialization_id', $data) || ! empty($data['is_consultant']) || ! empty($data['is_specialist']))) {
            throw UserException::rolesNotAllowed();
        }
        if ($roleIds !== null) {
            $this->guardRoles($roleIds, $actor);
        }

        return DB::transaction(function () use ($user, $data, $roleIds) {
            $attributes = Arr::except($data, ['roles']);
            $user->update($attributes);

            if ($roleIds !== null) {
                $before = $user->roles()->pluck('name')->sort()->values()->all();
                $user->syncRoles(Role::whereIn('id', $roleIds)->get());
                ActivityLogger::attach($user, ['roles' => [$before, $user->roles()->pluck('name')->sort()->values()->all()]]);
            }

            // A new password or a lost status ends every open session of the account.
            if (isset($attributes['password']) || $user->status !== UserStatus::Active) {
                $user->tokens()->delete();
            }

            return $this->show($user->refresh());
        });
    }

    public function deleteUser(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw UserException::cannotDeleteSelf();
        }
        $this->guardManage($user, $actor);

        if ($user->isParent() && ($count = $user->children()->count()) > 0) {
            throw FamilyException::guardianHasChildren($count);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete(); // soft delete
        });
    }

    /** Only a super admin may grant super_admin. */
    private function guardRoles(array $roleIds, User $actor): void
    {
        $grantsSuperAdmin = Role::whereIn('id', $roleIds)->where('name', Role::SUPER_ADMIN)->exists();

        if ($grantsSuperAdmin && ! $actor->isSuperAdmin()) {
            throw UserException::superAdminOnly();
        }
    }

    /** Only a super admin may edit or delete a super admin. */
    private function guardManage(Model $user, User $actor): void
    {
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            throw UserException::superAdminOnly();
        }
    }
}

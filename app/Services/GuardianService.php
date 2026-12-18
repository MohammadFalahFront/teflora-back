<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\FamilyException;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Guardians = parent accounts (users.type = parent). Staff with the permission can
 * add one (it creates the portal account), edit it, or delete it once it has no children.
 *
 * @extends BaseService<User>
 */
class GuardianService extends BaseService
{
    protected string $model = User::class;

    protected array $withCount = ['children'];

    protected array $searchable = ['name', 'email', 'phone'];

    /** For the child form's guardian picker. */
    public function options(): Collection
    {
        return $this->query()->orderBy('name')->get(['id', 'name', 'email', 'phone']);
    }

    /** @param  User  $guardian */
    public function show(Model $guardian): User
    {
        return $guardian->load(['children' => fn ($q) => $q->orderByDesc('id')])->loadCount('children');
    }

    /** Also used by the portal sign-up. */
    public function createGuardian(array $data): User
    {
        return DB::transaction(fn () => $this->show(User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'locale' => $data['locale'] ?? 'ar',
            'status' => $data['status'] ?? UserStatus::Active,
            'type' => UserType::Parent,
        ])));
    }

    public function updateGuardian(User $guardian, array $data): User
    {
        return DB::transaction(function () use ($guardian, $data) {
            $guardian->update($data);

            // A new password or a lost status ends every open session of the account.
            if (isset($data['password']) || $guardian->status !== UserStatus::Active) {
                $guardian->tokens()->delete();
            }

            return $this->show($guardian->refresh());
        });
    }

    protected function beforeDelete(Model $guardian): void
    {
        $count = $guardian->children()->count();
        if ($count > 0) {
            throw FamilyException::guardianHasChildren($count);
        }
    }

    protected function afterDelete(Model $guardian): void
    {
        $guardian->tokens()->delete();
    }

    protected function query(): Builder
    {
        return parent::query()->where('type', UserType::Parent);
    }
}

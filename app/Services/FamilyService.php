<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\FamilyException;
use App\Models\BookingRequest;
use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FamilyService
{
    public function guardians(array $params): LengthAwarePaginator
    {
        $query = Guardian::query()->with('user')->withCount('children');
        if (! empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(fn (Builder $builder) => $builder->where('full_name', 'like', "%{$term}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")));
        }

        return $query->orderByDesc('id')->paginate($this->perPage($params), ['*'], 'page', $this->page($params));
    }

    public function guardianOptions(): Collection
    {
        return Guardian::query()->with('user')->orderBy('id')->get();
    }

    public function guardian(Guardian $guardian): Guardian
    {
        return $guardian->load(['user', 'children']);
    }

    public function createGuardian(array $data): Guardian
    {
        return DB::transaction(function () use ($data) {
            $account = $data['user'];
            $user = User::create([
                'name' => $data['full_name']['ar'],
                'email' => $account['email'],
                'phone' => $account['phone'],
                'password' => $account['password'],
                'type' => UserType::Parent,
                'status' => $account['status'] ?? UserStatus::Active,
                'locale' => $account['locale'] ?? 'ar',
            ]);
            $guardian = Guardian::create([...Arr::except($data, 'user'), 'user_id' => $user->id]);

            return $this->guardian($guardian->refresh());
        });
    }

    public function updateGuardian(Guardian $guardian, array $data): Guardian
    {
        return DB::transaction(function () use ($guardian, $data) {
            if (isset($data['full_name']['ar'])) {
                $guardian->user->name = $data['full_name']['ar'];
            }
            if (isset($data['user'])) {
                $account = Arr::except($data['user'], ['password_confirmation']);
                $guardian->user->update($account);
                if (isset($account['password']) || (($account['status'] ?? null) !== null && $account['status'] !== 'active')) {
                    $guardian->user->tokens()->delete();
                }
            }
            $guardian->update(Arr::except($data, 'user'));
            if (isset($data['full_name']['ar'])) {
                $guardian->user->save();
            }

            return $this->guardian($guardian->refresh());
        });
    }

    public function deleteGuardian(Guardian $guardian): void
    {
        DB::transaction(function () use ($guardian) {
            $guardian->user->update(['status' => UserStatus::Inactive]);
            $guardian->user->tokens()->delete();
            $guardian->delete();
        });
    }

    public function children(array $params): LengthAwarePaginator
    {
        $query = Child::query();
        if (! empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('file_no', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhereHas('guardians.user', fn (Builder $user) => $user->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"));
            });
        }

        return $query->orderByDesc('id')->paginate($this->perPage($params), ['*'], 'page', $this->page($params));
    }

    public function childOptions(): Collection
    {
        return Child::query()->orderBy('file_no')->get();
    }

    public function child(Child $child): Child
    {
        return $child->load(['guardians.user']);
    }

    public function createChild(array $data, User $actor): Child
    {
        return DB::transaction(function () use ($data, $actor) {
            $guardians = $data['guardians'];
            $this->syncGuardians($guardians);
            $child = Child::create([...Arr::except($data, 'guardians'), 'created_by' => $actor->id]);
            $child->guardians()->sync($this->guardianPivot($guardians));

            return $this->child($child->refresh());
        });
    }

    public function updateChild(Child $child, array $data): Child
    {
        return DB::transaction(function () use ($child, $data) {
            if (array_key_exists('guardians', $data)) {
                $this->syncGuardians($data['guardians']);
                $child->guardians()->sync($this->guardianPivot($data['guardians']));
            }
            $child->update(Arr::except($data, 'guardians'));

            return $this->child($child->refresh());
        });
    }

    public function deleteChild(Child $child): void
    {
        $child->delete();
    }

    public function bookingRequests(array $params): LengthAwarePaginator
    {
        $query = BookingRequest::query();
        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        }
        if (! empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('reference', 'like', "%{$term}%")
                    ->orWhere('guardian_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('child_name', 'like', "%{$term}%");
            });
        }

        return $query->orderByDesc('id')->paginate($this->perPage($params), ['*'], 'page', $this->page($params));
    }

    public function bookingRequest(BookingRequest $bookingRequest): BookingRequest
    {
        return $bookingRequest->load(['handler', 'convertedChild']);
    }

    public function createBookingRequest(array $data, ?string $ipAddress): BookingRequest
    {
        return BookingRequest::create([
            ...$data,
            'reference' => $this->reference(),
            'source' => 'website',
            'status' => 'new',
            'ip_address' => $ipAddress,
        ]);
    }

    public function updateBookingRequest(BookingRequest $bookingRequest, array $data, User $actor): BookingRequest
    {
        $status = $data['status'] ?? $bookingRequest->status;
        $childId = array_key_exists('converted_child_id', $data)
            ? $data['converted_child_id']
            : $bookingRequest->converted_child_id;
        if ($status === 'converted' && $childId && ! Child::query()->whereKey($childId)->exists()) {
            throw FamilyException::childUnavailable();
        }
        $bookingRequest->update([...$data, 'handled_by' => $actor->id]);

        return $this->bookingRequest($bookingRequest->refresh());
    }

    public function deleteBookingRequest(BookingRequest $bookingRequest): void
    {
        $bookingRequest->delete();
    }

    private function syncGuardians(array $guardians): void
    {
        $ids = array_column($guardians, 'guardian_id');
        if (Guardian::query()->whereIn('id', $ids)->count() !== count(array_unique($ids))) {
            throw FamilyException::guardianUnavailable();
        }
        if (! collect($guardians)->contains(fn ($guardian) => (bool) ($guardian['is_primary'] ?? false))) {
            throw FamilyException::primaryGuardianRequired();
        }
    }

    private function guardianPivot(array $guardians): array
    {
        $pivot = [];
        foreach ($guardians as $guardian) {
            $pivot[$guardian['guardian_id']] = [
                'relationship' => $guardian['relationship'],
                'is_primary' => (bool) ($guardian['is_primary'] ?? false),
                'can_pickup' => (bool) ($guardian['can_pickup'] ?? false),
                'receives_notifications' => (bool) ($guardian['receives_notifications'] ?? true),
            ];
        }

        return $pivot;
    }

    private function reference(): string
    {
        do {
            $reference = 'TR-'.Str::upper(Str::random(8));
        } while (BookingRequest::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    private function perPage(array $params): int
    {
        return min((int) ($params['per_page'] ?? 10), 100);
    }

    private function page(array $params): int
    {
        return max((int) ($params['page'] ?? 1), 1);
    }
}

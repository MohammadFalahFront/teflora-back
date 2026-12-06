<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\OrganizationException;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class OrganizationService
{
    public function departments(array $params): LengthAwarePaginator
    {
        $query = Department::query()
            ->with(['head.user', 'deputy.user'])
            ->withCount('positions')
            ->addSelect([
                'employees_count' => Employee::query()
                    ->selectRaw('count(distinct employees.id)')
                    ->where(function (Builder $employees) {
                        $employees->whereColumn('employees.department_id', 'departments.id')
                            ->orWhereExists(fn ($pivot) => $pivot->selectRaw('1')
                                ->from('department_employee')
                                ->whereColumn('department_employee.employee_id', 'employees.id')
                                ->whereColumn('department_employee.department_id', 'departments.id'));
                    }),
            ]);

        return $this->paginate($query, $params, ['name', 'description'], 'sort_order');
    }

    public function departmentOptions(): Collection
    {
        return Department::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    public function department(Department $department): Department
    {
        return $department->load(['head.user', 'deputy.user', 'employees.user', 'positions']);
    }

    public function createDepartment(array $data): Department
    {
        return Department::create($data)->refresh();
    }

    public function updateDepartment(Department $department, array $data): Department
    {
        $department->update($data);

        return $department->refresh();
    }

    public function deleteDepartment(Department $department): void
    {
        if ($department->employees()->exists()
            || Employee::query()->where('department_id', $department->id)->exists()
            || $department->positions()->exists()) {
            throw OrganizationException::inUse('department');
        }

        $department->delete();
    }

    public function positions(array $params): LengthAwarePaginator
    {
        $query = Position::query()->with(['parent', 'department'])->withCount(['children', 'employees']);
        if (! empty($params['department_id'])) {
            $query->where('department_id', $params['department_id']);
        }

        return $this->paginate($query, $params, ['name', 'org_level'], 'sort_order');
    }

    public function positionOptions(): Collection
    {
        return Position::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    public function position(Position $position): Position
    {
        return $position->load(['parent', 'department', 'children', 'employees.user']);
    }

    public function createPosition(array $data): Position
    {
        return Position::create($data)->refresh();
    }

    public function updatePosition(Position $position, array $data): Position
    {
        if (isset($data['parent_id']) && $this->isDescendant($position, (int) $data['parent_id'])) {
            throw OrganizationException::positionCycle();
        }
        $position->update($data);

        return $position->refresh();
    }

    public function deletePosition(Position $position): void
    {
        if ($position->employees()->exists() || $position->children()->exists()) {
            throw OrganizationException::inUse('position');
        }
        $position->delete();
    }

    public function shifts(array $params): LengthAwarePaginator
    {
        return $this->paginate(Shift::query()->withCount('employees'), $params, ['name']);
    }

    public function shiftOptions(): Collection
    {
        return Shift::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('id')->get();
    }

    public function shift(Shift $shift): Shift
    {
        return $shift->load('employees.user');
    }

    public function createShift(array $data): Shift
    {
        return DB::transaction(function () use ($data) {
            if ($data['is_default'] ?? false) {
                Shift::query()->update(['is_default' => false]);
            }

            return Shift::create($data)->refresh();
        });
    }

    public function updateShift(Shift $shift, array $data): Shift
    {
        return DB::transaction(function () use ($shift, $data) {
            if ($data['is_default'] ?? false) {
                Shift::query()->where('id', '!=', $shift->id)->update(['is_default' => false]);
            }
            $shift->update($data);

            return $shift->refresh();
        });
    }

    public function deleteShift(Shift $shift): void
    {
        if ($shift->employees()->exists()) {
            throw OrganizationException::inUse('shift');
        }
        $shift->delete();
    }

    public function employees(array $params): LengthAwarePaginator
    {
        $query = Employee::query()->with(['user', 'department', 'position', 'shift', 'specialization']);
        foreach (['department_id', 'position_id', 'shift_id', 'specialization_id', 'status'] as $filter) {
            if (isset($params[$filter]) && $params[$filter] !== '') {
                $query->where($filter, $params[$filter]);
            }
        }
        if (! empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('employee_no', 'like', "%{$term}%")
                    ->orWhere('full_name', 'like', "%{$term}%")
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"));
            });
        }

        return $query->orderBy('employee_no')->orderBy('id')
            ->paginate(min((int) ($params['per_page'] ?? 10), 100), ['*'], 'page', (int) ($params['page'] ?? 1));
    }

    public function employeeOptions(): Collection
    {
        return Employee::query()->with('user')->where('status', 'active')->orderBy('employee_no')->get();
    }

    public function employee(Employee $employee): Employee
    {
        return $employee->load(['user.roles', 'department', 'position', 'shift', 'specialization', 'manager.user', 'specializations', 'departments']);
    }

    public function createEmployee(array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($data, $actor) {
            $account = $data['user'];
            $roles = $account['roles'];
            $this->guardRoles($roles, $actor);
            $user = User::create([
                'name' => $data['full_name']['ar'] ?? $account['name'],
                'email' => $account['email'],
                'phone' => $account['phone'] ?? null,
                'password' => $account['password'],
                'type' => UserType::Employee,
                'status' => $account['status'] ?? (in_array($data['status'] ?? 'active', ['inactive', 'terminated'], true)
                    ? UserStatus::Inactive
                    : UserStatus::Active),
                'locale' => $account['locale'] ?? 'ar',
            ]);
            $user->syncRoles(Role::whereIn('id', $roles)->get());
            $employee = Employee::create([...Arr::except($data, ['user', 'specialization_ids', 'department_ids']), 'user_id' => $user->id]);
            $employee->specializations()->sync($data['specialization_ids'] ?? []);
            $employee->departments()->sync($data['department_ids'] ?? []);

            return $this->employee($employee->refresh());
        });
    }

    public function updateEmployee(Employee $employee, array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($employee, $data, $actor) {
            $account = $data['user'] ?? [];
            $roles = $account['roles'] ?? null;
            if ($roles !== null) {
                $this->guardRoles($roles, $actor);
            }
            if (isset($data['full_name']['ar'])) {
                $employee->user->name = $data['full_name']['ar'];
                $employee->user->save();
            }
            if ($account !== []) {
                $employee->user->update(Arr::except($account, ['roles', 'password_confirmation']));
                if ($roles !== null) {
                    $employee->user->syncRoles(Role::whereIn('id', $roles)->get());
                }
                if (isset($account['password']) || ($account['status'] ?? null) !== null && $account['status'] !== 'active') {
                    $employee->user->tokens()->delete();
                }
            }
            $employee->update(Arr::except($data, ['user', 'specialization_ids', 'department_ids']));
            if (in_array($employee->status, ['inactive', 'terminated'], true) && $employee->user->status !== UserStatus::Inactive) {
                $employee->user->update(['status' => UserStatus::Inactive]);
                $employee->user->tokens()->delete();
            }
            if (array_key_exists('specialization_ids', $data)) {
                $employee->specializations()->sync($data['specialization_ids']);
            }
            if (array_key_exists('department_ids', $data)) {
                $employee->departments()->sync($data['department_ids']);
            }

            return $this->employee($employee->refresh());
        });
    }

    public function deleteEmployee(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee->user->update(['status' => UserStatus::Inactive]);
            $employee->user->tokens()->delete();
            $employee->delete();
        });
    }

    private function paginate(Builder $query, array $params, array $searchColumns, string $orderBy = 'id'): LengthAwarePaginator
    {
        if (! empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function (Builder $builder) use ($term, $searchColumns) {
                foreach ($searchColumns as $column) {
                    $builder->orWhere($column, 'like', "%{$term}%");
                }
            });
        }
        foreach (['is_active', 'kind'] as $filter) {
            if (isset($params[$filter]) && $params[$filter] !== '') {
                $query->where($filter, $params[$filter]);
            }
        }

        return $query->orderBy($orderBy)->orderBy('id')
            ->paginate(min((int) ($params['per_page'] ?? 10), 100), ['*'], 'page', (int) ($params['page'] ?? 1));
    }

    private function isDescendant(Position $position, int $parentId): bool
    {
        $parent = Position::find($parentId);
        while ($parent) {
            if ($parent->is($position)) {
                return true;
            }
            $parent = $parent->parent;
        }

        return false;
    }

    private function guardRoles(array $roleIds, User $actor): void
    {
        $roles = Role::with('permissions')->whereIn('id', $roleIds)->get();
        if ($roles->count() !== count(array_unique($roleIds))) {
            throw OrganizationException::invalidRole();
        }
        if (! $actor->isSuperAdmin()) {
            $owned = $actor->getAllPermissions()->pluck('name')->all();
            foreach ($roles as $role) {
                if ($role->name === Role::SUPER_ADMIN || $role->permissions->contains(fn ($permission) => ! in_array($permission->name, $owned, true))) {
                    throw OrganizationException::invalidRole();
                }
            }
        }
    }
}

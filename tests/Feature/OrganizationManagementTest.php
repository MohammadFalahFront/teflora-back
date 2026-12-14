<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrganizationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->withHeader('Accept-Language', 'en');
    }

    private function actor(?array $permissions = null): User
    {
        $user = User::factory()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_department_position_and_shift_crud(): void
    {
        $this->actor();

        $department = $this->postJson('/api/admin/departments', [
            'name' => ['ar' => 'النطق', 'en' => 'Speech'],
            'kind' => 'clinical',
        ])->assertCreated()->assertJsonPath('data.name', 'Speech')->json('data');

        $position = $this->postJson('/api/admin/positions', [
            'name' => ['ar' => 'أخصائي', 'en' => 'Therapist'],
            'department_id' => $department['id'],
            'org_level' => 'staff',
        ])->assertCreated()->assertJsonPath('data.department_id', $department['id'])->json('data');

        $this->patchJson('/api/admin/positions/'.$position['id'], ['name' => ['ar' => 'كبير الأخصائيين']])
            ->assertOk()->assertJsonPath('data.name_translations.ar', 'كبير الأخصائيين');

        $shift = $this->postJson('/api/admin/shifts', [
            'name' => ['ar' => 'الصباحي', 'en' => 'Morning'],
            'grace_minutes' => 10,
            'is_default' => true,
        ])->assertCreated()->json('data');

        $this->getJson('/api/admin/departments?per_page=1')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.positions_count', 1);
        $this->getJson('/api/admin/shifts/options')->assertOk()->assertJsonPath('data.0.is_default', true);
        $this->deleteJson('/api/admin/positions/'.$position['id'])->assertOk();
        $this->deleteJson('/api/admin/shifts/'.$shift['id'])->assertOk();
        $this->deleteJson('/api/admin/departments/'.$department['id'])->assertOk();
    }

    public function test_employee_creation_provisions_a_staff_account_and_role(): void
    {
        $this->actor();
        $role = Role::create(['name' => 'therapist', 'guard_name' => 'web', 'display_name' => ['ar' => 'أخصائي', 'en' => 'Therapist']]);
        $department = $this->postJson('/api/admin/departments', [
            'name' => ['ar' => 'العلاج', 'en' => 'Therapy'],
            'kind' => 'clinical',
        ])->assertCreated()->json('data');

        $employee = $this->postJson('/api/admin/employees', [
            'employee_no' => 'EMP-01',
            'full_name' => ['ar' => 'سارة علي', 'en' => 'Sara Ali'],
            'department_id' => $department['id'],
            'user' => [
                'email' => 'sara@example.test',
                'phone' => '+966500000001',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'roles' => [$role->id],
            ],
            'is_therapist' => true,
            'status' => 'active',
        ])->assertCreated()
            ->assertJsonPath('data.employee_no', 'EMP-01')
            ->assertJsonPath('data.full_name', 'Sara Ali')
            ->assertJsonPath('data.roles.0.name', 'therapist')
            ->json('data');

        $this->assertDatabaseHas('users', ['email' => 'sara@example.test', 'type' => 'employee']);
        $additionalDepartment = $this->postJson('/api/admin/departments', [
            'name' => ['ar' => 'التقييم', 'en' => 'Assessment'],
            'kind' => 'clinical',
        ])->assertCreated()->json('data');
        Employee::findOrFail($employee['id'])->departments()->attach($additionalDepartment['id']);
        $this->getJson('/api/admin/employees/'.$employee['id'])
            ->assertOk()
            ->assertJsonPath('data.department_name', 'Therapy')
            ->assertJsonPath('data.department_names.0', 'Assessment')
            ->assertJsonPath('data.specialization_names', []);
        $employeeList = $this->getJson('/api/admin/employees?search=EMP-01')
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertArrayNotHasKey('basic_salary', $employeeList->json('data.0'));
        $this->getJson('/api/admin/departments')->assertOk()->assertJsonPath('data.0.employees_count', 1);
    }

    public function test_employee_create_is_permission_protected(): void
    {
        $this->actor(['employees.index']);

        $this->postJson('/api/admin/employees', [])->assertForbidden()->assertJsonPath('reason', 'forbidden');
    }

    public function test_cannot_create_a_cyclic_position_tree(): void
    {
        $this->actor();
        $parent = $this->postJson('/api/admin/positions', [
            'name' => ['ar' => 'مدير', 'en' => 'Director'],
            'org_level' => 'management',
        ])->assertCreated()->json('data');
        $child = $this->postJson('/api/admin/positions', [
            'name' => ['ar' => 'مشرف', 'en' => 'Supervisor'],
            'parent_id' => $parent['id'],
            'org_level' => 'supervisory',
        ])->assertCreated()->json('data');

        $this->patchJson('/api/admin/positions/'.$parent['id'], ['parent_id' => $child['id']])
            ->assertUnprocessable()->assertJsonPath('reason', 'position_cycle');
    }
}

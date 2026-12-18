<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/users';

    private Role $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->editor = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    }

    /** Super admin by default, or a staff member holding just $permissions. */
    private function actor(?array $permissions = null): User
    {
        $user = User::factory()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Reception Admin',
            'email' => 'reception@teflora.test',
            'phone' => '0790000000',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [$this->editor->id],
            ...$overrides,
        ];
    }

    public function test_create_employee_account(): void
    {
        $this->actor();

        $this->postJson(self::URL, $this->payload(['type' => 'parent']))
            ->assertCreated()
            ->assertJsonPath('data.type', 'employee') // the payload cannot choose the type
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.roles.0.name', 'editor')
            ->assertJsonMissingPath('data.password');

        $this->assertTrue(User::where('email', 'reception@teflora.test')->first()->hasRole('editor'));
    }

    public function test_cannot_create_without_signing_in_or_without_permission(): void
    {
        $this->postJson(self::URL, $this->payload())->assertUnauthorized()->assertJsonPath('reason', 'unauthenticated');

        $this->actor(['users.index']);
        $this->postJson(self::URL, $this->payload())->assertForbidden()->assertJsonPath('reason', 'forbidden');
    }

    public function test_parent_accounts_cannot_create_admins(): void
    {
        Sanctum::actingAs(User::factory()->parent()->create());

        $this->postJson(self::URL, $this->payload())->assertForbidden();
    }

    public function test_create_validation(): void
    {
        $this->actor();
        User::factory()->create(['email' => 'taken@teflora.test']);

        $res = $this->postJson(self::URL, ['email' => 'taken@teflora.test', 'password' => 'short', 'password_confirmation' => 'other', 'roles' => []])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'validation_failed');

        foreach (['name', 'email', 'password', 'roles'] as $field) {
            $this->assertArrayHasKey($field, $res->json('errors'));
        }
    }

    public function test_only_a_super_admin_grants_super_admin(): void
    {
        $this->actor(['users.create']);
        $super = Role::findByName(Role::SUPER_ADMIN, 'web');

        $this->postJson(self::URL, $this->payload(['roles' => [$super->id]]))
            ->assertForbidden()
            ->assertJsonPath('reason', 'super_admin_only');
    }

    public function test_list_with_search_status_and_type(): void
    {
        $this->actor();
        User::factory()->create(['name' => 'Lina Haddad', 'email' => 'lina@teflora.test']);
        User::factory()->parent()->create(['name' => 'Omar Parent']);
        User::factory()->status(UserStatus::Suspended)->create(['name' => 'Sami Suspended']);

        $this->getJson(self::URL.'?search=lina')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Lina Haddad');
        $this->getJson(self::URL.'?type=parent')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.type', 'parent');
        $this->getJson(self::URL.'?status=suspended')->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?status=bogus')->assertStatus(422)->assertJsonPath('reason', 'validation_failed');
        $this->getJson(self::URL)->assertJsonPath('meta.per_page', 10)->assertJsonPath('meta.total', 4);
    }

    public function test_update_and_password_change_ends_sessions(): void
    {
        $this->actor();
        $user = User::factory()->create();
        $user->createToken('old');

        $this->patchJson(self::URL."/{$user->id}", ['name' => 'New Name', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_employee_specialization_is_saved_and_shown(): void
    {
        $this->actor();
        $speech = Specialization::factory()->create();

        $id = $this->postJson(self::URL, $this->payload(['specialization_id' => $speech->id]))
            ->assertCreated()
            ->assertJsonPath('data.specialization.id', $speech->id)
            ->json('data.id');

        $this->patchJson(self::URL."/{$id}", ['specialization_id' => null])
            ->assertOk()
            ->assertJsonPath('data.specialization', null);

        $this->postJson(self::URL, $this->payload(['email' => 'x@teflora.test', 'phone' => null, 'specialization_id' => 9999]))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['specialization_id']]);
    }

    public function test_parents_cannot_get_a_specialization(): void
    {
        $this->actor();
        $parent = User::factory()->parent()->create();

        $this->patchJson(self::URL."/{$parent->id}", ['specialization_id' => Specialization::factory()->create()->id])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'roles_not_allowed');
    }

    public function test_seeder_removes_permissions_of_dropped_modules(): void
    {
        Permission::create(['name' => 'iep_plans.index', 'guard_name' => 'web', 'group' => 'iep_plans', 'display_name' => ['ar' => 'x', 'en' => 'x']]);

        $this->seed(RolePermissionSeeder::class);

        $this->assertFalse(Permission::where('name', 'iep_plans.index')->exists());
        $this->assertTrue(Permission::where('name', 'users.index')->exists());
    }

    public function test_parents_cannot_get_roles(): void
    {
        $this->actor();
        $parent = User::factory()->parent()->create();

        $this->patchJson(self::URL."/{$parent->id}", ['roles' => [$this->editor->id]])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'roles_not_allowed');
    }

    public function test_self_protection(): void
    {
        $me = $this->actor();

        $this->patchJson(self::URL."/{$me->id}", ['status' => 'inactive'])->assertJsonPath('reason', 'cannot_deactivate_self');
        $this->deleteJson(self::URL."/{$me->id}")->assertJsonPath('reason', 'cannot_delete_self');
    }

    public function test_non_super_admin_cannot_touch_a_super_admin(): void
    {
        $super = User::factory()->create();
        $super->assignRole(Role::SUPER_ADMIN);
        $this->actor(['users.update', 'users.delete']);

        $this->patchJson(self::URL."/{$super->id}", ['name' => 'x'])->assertForbidden()->assertJsonPath('reason', 'super_admin_only');
        $this->deleteJson(self::URL."/{$super->id}")->assertForbidden();
    }

    public function test_delete_is_soft_and_ends_sessions(): void
    {
        $this->actor();
        $user = User::factory()->create();
        $user->createToken('t');

        $this->deleteJson(self::URL."/{$user->id}")->assertOk()->assertJsonPath('data', null);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertSame(0, $user->tokens()->count());
        $this->getJson(self::URL."/{$user->id}")->assertNotFound();
    }
}

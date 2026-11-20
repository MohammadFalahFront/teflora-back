<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/roles';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function actor(?array $permissions = null): User
    {
        $user = User::factory()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    private function role(string $name = 'reception', array $permissions = []): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web', 'display_name' => ['ar' => 'الاستقبال', 'en' => 'Reception']]);
        $role->syncPermissions($permissions);

        return $role;
    }

    public function test_create_role_with_permissions(): void
    {
        $this->actor();

        $this->postJson(self::URL, [
            'name' => 'reception',
            'display_name' => ['ar' => 'الاستقبال', 'en' => 'Reception'],
            'description' => 'Front desk',
            'permissions' => ['users.index', 'users.show'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'reception')
            ->assertJsonPath('data.display_name', 'Reception')
            ->assertJsonPath('data.display_name_translations.ar', 'الاستقبال')
            ->assertJsonPath('data.is_system', false)
            ->assertJsonPath('data.permissions', ['users.index', 'users.show'])
            ->assertJsonPath('data.permissions_count', 2);
    }

    public function test_create_validation(): void
    {
        $this->actor();

        $res = $this->postJson(self::URL, ['name' => 'Bad Name', 'display_name' => ['en' => 'x'], 'permissions' => ['nope.index']])
            ->assertStatus(422);

        foreach (['name', 'display_name.ar', 'permissions.0'] as $field) {
            $this->assertArrayHasKey($field, $res->json('errors'));
        }
    }

    public function test_cannot_grant_permissions_you_do_not_hold(): void
    {
        $this->actor(['roles.create', 'users.index']);

        $this->postJson(self::URL, ['name' => 'x', 'display_name' => ['ar' => 'س'], 'permissions' => ['users.index', 'users.delete']])
            ->assertForbidden()
            ->assertJsonPath('reason', 'permissions_not_owned')
            ->assertJsonPath('data.permissions', ['users.delete']);
    }

    public function test_update_keeps_permissions_the_editor_cannot_see(): void
    {
        $role = $this->role('reception', ['users.index', 'roles.delete']);
        $this->actor(['roles.update', 'users.index', 'users.show']);

        $this->patchJson(self::URL."/{$role->id}", ['permissions' => ['users.show']])
            ->assertOk()
            ->assertJsonPath('data.permissions', ['roles.delete', 'users.show']);
    }

    public function test_system_role_is_locked(): void
    {
        $this->actor();
        $super = Role::findByName(Role::SUPER_ADMIN, 'web');

        $this->patchJson(self::URL."/{$super->id}", ['description' => 'x'])->assertForbidden()->assertJsonPath('reason', 'system_role');
        $this->deleteJson(self::URL."/{$super->id}")->assertForbidden()->assertJsonPath('reason', 'system_role');
    }

    public function test_role_in_use_cannot_be_deleted(): void
    {
        $this->actor();
        $role = $this->role();
        User::factory()->create()->assignRole($role);

        $this->deleteJson(self::URL."/{$role->id}")
            ->assertStatus(409)
            ->assertJsonPath('reason', 'in_use')
            ->assertJsonPath('data.users_count', 1);

        $empty = $this->role('empty');
        $this->deleteJson(self::URL."/{$empty->id}")->assertOk();
        $this->assertDatabaseMissing('roles', ['id' => $empty->id]);
    }

    public function test_list_search_and_counts(): void
    {
        $this->actor();
        $this->role('reception', ['users.index']);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.per_page', 10);
        $this->getJson(self::URL.'?search=recep')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.users_count', 0)
            ->assertJsonPath('data.0.permissions_count', 1);
    }

    public function test_options_hide_super_admin_from_others(): void
    {
        $this->role();
        $this->actor(['users.create']);

        $names = collect($this->getJson(self::URL.'/options')->assertOk()->json('data'))->pluck('name');
        $this->assertNotContains(Role::SUPER_ADMIN, $names);
        $this->assertContains('reception', $names);
    }

    public function test_permissions_grouped_by_module(): void
    {
        $this->actor();

        $groups = $this->getJson('/api/admin/permissions')->assertOk()->json('data');
        $users = collect($groups)->firstWhere('group', 'users');

        $this->assertSame('Users', $users['label']);
        $this->assertSame(['users.index', 'users.show', 'users.create', 'users.update', 'users.delete'], array_column($users['permissions'], 'name'));
        $this->assertSame('List Users', $users['permissions'][0]['label']);
    }

    public function test_every_route_checks_its_permission(): void
    {
        $role = $this->role();
        $this->actor(['roles.index']);

        $this->getJson(self::URL)->assertOk();
        $this->getJson(self::URL."/{$role->id}")->assertForbidden();
        $this->getJson('/api/admin/permissions')->assertForbidden();
    }
}

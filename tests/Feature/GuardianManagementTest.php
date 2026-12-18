<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GuardianManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/guardians';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function actor(?array $permissions = null): User
    {
        $user = User::factory()->employee()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Sara Ahmad',
            'email' => 'sara@teflora.test',
            'phone' => '0790000001',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            ...$overrides,
        ];
    }

    public function test_staff_creates_a_parent_account(): void
    {
        $this->actor(['guardians.create']);

        $id = $this->postJson(self::URL, $this->payload(['type' => 'employee']))
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sara Ahmad')
            ->assertJsonPath('data.children_count', 0)
            ->json('data.id');

        $this->assertTrue(User::find($id)->isParent());
        $this->postJson('/api/auth/parent/login', ['email' => 'sara@teflora.test', 'password' => 'secret-pass'])->assertOk();
    }

    public function test_list_shows_only_parents_and_searches(): void
    {
        $this->actor(['guardians.index']);
        User::factory()->parent()->create(['name' => 'Omar Parent']);
        User::factory()->parent()->create(['name' => 'Huda Parent', 'phone' => '0791112222']);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson(self::URL.'?search=0791112222')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Huda Parent');
    }

    public function test_a_staff_id_is_not_a_guardian(): void
    {
        $actor = $this->actor();

        $this->getJson(self::URL."/{$actor->id}")->assertNotFound();
        $this->patchJson(self::URL."/{$actor->id}", ['name' => 'x'])->assertNotFound();
    }

    public function test_show_lists_the_children(): void
    {
        $this->actor(['guardians.show']);
        $child = Child::factory()->create();

        $this->getJson(self::URL."/{$child->guardian_id}")
            ->assertOk()
            ->assertJsonPath('data.children_count', 1)
            ->assertJsonPath('data.children.0.file_no', $child->file_no);
    }

    public function test_staff_sets_a_new_password_and_sessions_end(): void
    {
        $this->actor(['guardians.update']);
        $parent = User::factory()->parent()->create();
        $parent->createToken('old');

        $this->patchJson(self::URL."/{$parent->id}", ['password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])->assertOk();

        $this->assertSame(0, $parent->tokens()->count());
    }

    public function test_cannot_delete_a_guardian_with_children(): void
    {
        $this->actor(['guardians.delete', 'users.delete']);
        $child = Child::factory()->create();

        $this->deleteJson(self::URL."/{$child->guardian_id}")
            ->assertStatus(409)
            ->assertJsonPath('reason', 'guardian_has_children')
            ->assertJsonPath('data.children_count', 1);
        $this->deleteJson("/api/admin/users/{$child->guardian_id}")->assertStatus(409);

        $child->delete();
        $this->deleteJson(self::URL."/{$child->guardian_id}")->assertOk();
        $this->assertSoftDeleted('users', ['id' => $child->guardian_id]);
    }

    public function test_permissions_are_required(): void
    {
        $this->actor([]);

        $this->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL, $this->payload())->assertForbidden();
    }
}

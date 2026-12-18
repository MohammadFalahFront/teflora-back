<?php

namespace Tests\Feature;

use App\Models\Recommendation;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecommendationBankTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/recommendations';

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

    public function test_create_update_and_show(): void
    {
        $actor = $this->actor();
        $speech = Specialization::factory()->create();

        $id = $this->postJson(self::URL, ['title' => 'Read together', 'body' => 'Read a short story every day.', 'specialization_id' => $speech->id])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Read together')
            ->assertJsonPath('data.specialization.id', $speech->id)
            ->assertJsonPath('data.is_active', true)
            ->json('data.id');

        $this->assertSame($actor->id, Recommendation::find($id)->created_by);

        $this->patchJson(self::URL."/{$id}", ['is_active' => false, 'specialization_id' => null])
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.specialization', null);
    }

    public function test_validation(): void
    {
        $this->actor();
        $res = $this->postJson(self::URL, ['specialization_id' => 999])->assertStatus(422);
        foreach (['title', 'body', 'specialization_id'] as $field) {
            $this->assertArrayHasKey($field, $res->json('errors'));
        }
    }

    public function test_search_and_options(): void
    {
        $this->actor();
        $speech = Specialization::factory()->create();
        Recommendation::create(['title' => 'Read together', 'body' => 'stories', 'specialization_id' => $speech->id]);
        Recommendation::create(['title' => 'Outdoor play', 'body' => 'park time']);
        Recommendation::create(['title' => 'Old one', 'body' => 'x', 'is_active' => false]);

        $this->getJson(self::URL.'?search=park')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title', 'Outdoor play');
        $this->getJson(self::URL.'/options')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson(self::URL."/options?specialization_id={$speech->id}")->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_delete_needs_permission(): void
    {
        $item = Recommendation::create(['title' => 'x', 'body' => 'y']);
        $this->actor(['recommendations.index']);
        $this->deleteJson(self::URL."/{$item->id}")->assertForbidden();

        $this->actor(['recommendations.delete']);
        $this->deleteJson(self::URL."/{$item->id}")->assertOk();
        $this->assertSame(0, Recommendation::count());
    }
}

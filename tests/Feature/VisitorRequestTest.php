<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\VisitorRequest;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VisitorRequestTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/visitor-requests';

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
            'visitor_name' => 'Huda Saleh',
            'phone' => '0791234567',
            'email' => null,
            'child_name' => 'Omar',
            'child_date_of_birth' => '2022-03-10',
            'child_gender' => 'male',
            'notes' => 'Late speech',
            ...$overrides,
        ];
    }

    private function request(array $overrides = []): VisitorRequest
    {
        $request = VisitorRequest::create([...$this->payload(), ...$overrides]);
        $request->update(['reference' => sprintf('V-%05d', $request->id)]);

        return $request;
    }

    public function test_visitor_submits_without_account(): void
    {
        $this->postJson('/api/visitor-requests', $this->payload())
            ->assertCreated()
            ->assertJsonPath('message', __('messages.visitor_requests.received'));

        $saved = VisitorRequest::sole();
        $this->assertSame('V-00001', $saved->reference);
        $this->assertSame('Omar', $saved->child_name);
        $this->assertNull($saved->contacted_at);
    }

    public function test_public_form_validation(): void
    {
        $res = $this->postJson('/api/visitor-requests', ['phone' => 'abc', 'child_gender' => 'x', 'child_date_of_birth' => now()->addDay()->toDateString()])
            ->assertStatus(422);

        foreach (['visitor_name', 'phone', 'child_name', 'child_gender', 'child_date_of_birth'] as $field) {
            $this->assertArrayHasKey($field, $res->json('errors'));
        }
    }

    public function test_bot_trap_saves_nothing(): void
    {
        $this->postJson('/api/visitor-requests', $this->payload(['website' => 'http://spam.test']))->assertCreated();
        $this->assertSame(0, VisitorRequest::count());
    }

    public function test_public_form_is_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/visitor-requests', $this->payload())->assertCreated();
        }
        $this->postJson('/api/visitor-requests', $this->payload())->assertStatus(429);
    }

    public function test_list_search_and_contacted_filter(): void
    {
        $this->actor();
        $this->request(['child_name' => 'Omar']);
        $this->request(['child_name' => 'Lina', 'visitor_name' => 'Rana', 'contacted_at' => now()]);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson(self::URL.'?contacted=0')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.child_name', 'Omar');
        $this->getJson(self::URL.'?contacted=1')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.contacted', true);
        $this->getJson(self::URL.'?search=Rana')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_mark_and_unmark_contacted(): void
    {
        $actor = $this->actor();
        $request = $this->request();

        $this->patchJson(self::URL."/{$request->id}/contact", ['contacted' => true, 'contact_note' => 'Booked a visit'])
            ->assertOk()
            ->assertJsonPath('data.contacted', true)
            ->assertJsonPath('data.contacted_by.id', $actor->id)
            ->assertJsonPath('data.contact_note', 'Booked a visit');

        $this->patchJson(self::URL."/{$request->id}/contact", ['contacted' => false])
            ->assertOk()
            ->assertJsonPath('data.contacted', false)
            ->assertJsonPath('data.contacted_by', null);
    }

    public function test_delete_and_permissions(): void
    {
        $request = $this->request();

        $this->actor(['visitor_requests.index']);
        $this->deleteJson(self::URL."/{$request->id}")->assertForbidden();

        $this->actor(['visitor_requests.delete']);
        $this->deleteJson(self::URL."/{$request->id}")->assertOk();
        $this->assertSame(0, VisitorRequest::count());
    }

    public function test_parents_cannot_reach_admin_list(): void
    {
        Sanctum::actingAs(User::factory()->parent()->create());
        $this->getJson(self::URL)->assertForbidden();
    }
}

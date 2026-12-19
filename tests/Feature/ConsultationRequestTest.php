<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ConsultationRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ConsultationRequestReviewed;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConsultationRequestTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/consultation-requests';

    private User $parent;

    private Child $child;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->parent = User::factory()->parent()->create(['name' => 'Ahmad Yousef', 'phone' => '0791112222']);
        $this->child = Child::factory()->create(['guardian_id' => $this->parent->id, 'first_name' => 'يزن']);
    }

    private function admin(?array $permissions = null): User
    {
        $user = User::factory()->employee()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    private function submit(array $overrides = [])
    {
        Sanctum::actingAs($this->parent);

        return $this->postJson("/api/me/children/{$this->child->id}/consultation-requests", [
            'main_concern' => 'لا يتكلم جملًا كاملة ويغضب بسرعة',
            'noticed_since' => 'منذ سنة',
            ...$overrides,
        ]);
    }

    public function test_parent_submits_one_open_request_per_child(): void
    {
        $this->submit()->assertCreated()
            ->assertJsonPath('data.reference', 'R-00001')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.child.id', $this->child->id);

        $this->submit()->assertStatus(409)->assertJsonPath('reason', 'open_request_exists');

        $this->getJson('/api/me/consultation-requests')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_parent_cannot_use_another_child(): void
    {
        $other = Child::factory()->create();
        Sanctum::actingAs($this->parent);
        $this->postJson("/api/me/children/{$other->id}/consultation-requests", ['main_concern' => 'xxxxxxxxxxxx'])->assertNotFound();

        $this->submit(['main_concern' => 'short'])->assertStatus(422);
    }

    public function test_accept_notifies_parent_and_blocks_second_review(): void
    {
        Notification::fake();
        $id = $this->submit()->json('data.id');
        $admin = $this->admin();

        $this->postJson(self::URL."/{$id}/review", ['decision' => 'accepted', 'note' => 'سنتواصل معكم'])
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.reviewed_by.id', $admin->id)
            ->assertJsonPath('data.review_note', 'سنتواصل معكم');

        Notification::assertSentTo($this->parent, ConsultationRequestReviewed::class);

        $this->postJson(self::URL."/{$id}/review", ['decision' => 'rejected'])->assertStatus(409)->assertJsonPath('reason', 'already_reviewed');

        // Accepted is still open: no new request yet.
        $this->submit()->assertStatus(409);
    }

    public function test_after_rejection_parent_may_apply_again(): void
    {
        $id = $this->submit()->json('data.id');
        $this->admin();
        $this->postJson(self::URL."/{$id}/review", ['decision' => 'rejected'])->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->submit()->assertCreated();

        // The portal notification is stored.
        Sanctum::actingAs($this->parent);
        $this->getJson('/api/me/notifications')->assertOk()
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonPath('data.items.0.kind', 'consultation_request_rejected');
        $this->postJson('/api/me/notifications/read-all')->assertOk();
        $this->getJson('/api/me/notifications')->assertJsonPath('data.unread_count', 0);
    }

    public function test_admin_list_filters(): void
    {
        $id = $this->submit()->json('data.id');
        ConsultationRequest::whereKey($id)->update(['created_at' => now()->subDays(10)]);
        $other = Child::factory()->create(['first_name' => 'لين']);
        Sanctum::actingAs($other->guardian);
        $this->postJson("/api/me/children/{$other->id}/consultation-requests", ['main_concern' => 'تأخر في المشي والحركة'])->assertCreated();

        $this->admin();
        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson(self::URL.'?search=يزن')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?search=0791112222')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?status=accepted')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson(self::URL.'?date_from='.now()->subDays(2)->toDateString())->assertOk()->assertJsonPath('meta.total', 1);
    }

    /** A server where the roles were seeded before this module existed: the general manager still gets in. */
    public function test_super_admin_needs_no_seeded_permission(): void
    {
        $id = $this->submit()->assertCreated()->json('data.id');
        \Spatie\Permission\Models\Permission::where('name', 'like', 'consultation_requests.%')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->app['auth']->forgetGuards();

        $this->admin();
        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/auth/me')->assertOk()->assertJsonFragment(['consultation_requests.review']);
        $this->postJson(self::URL."/{$id}/review", ['decision' => 'accepted'])->assertOk();
    }

    public function test_review_needs_permission(): void
    {
        $id = $this->submit()->json('data.id');
        $this->admin(['consultation_requests.index', 'consultation_requests.show']);
        $this->getJson(self::URL."/{$id}")->assertOk();
        $this->postJson(self::URL."/{$id}/review", ['decision' => 'accepted'])->assertForbidden();
    }
}

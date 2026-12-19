<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Staff get a dashboard notification when something needs them: whoever holds the permission that acts on it. */
class StaffNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function as(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_events_reach_permission_holders_only(): void
    {
        $reviewer = User::factory()->employee()->create();
        $reviewer->givePermissionTo('consultation_requests.review');
        $support = User::factory()->employee()->create();
        $support->givePermissionTo('support_messages.reply');
        $inactive = User::factory()->employee()->create(['status' => 'inactive']);
        $inactive->givePermissionTo(['consultation_requests.review', 'support_messages.reply', 'visitor_requests.index']);
        $other = User::factory()->employee()->create();

        $parent = User::factory()->parent()->create(['name' => 'Huda']);
        $child = Child::factory()->create(['guardian_id' => $parent->id]);
        $token = $parent->createToken('p')->plainTextToken;

        $this->as($token)->postJson("/api/me/children/{$child->id}/consultation-requests", ['main_concern' => 'تأخر واضح في الكلام عند الطفل'])->assertCreated();
        $this->as($token)->postJson('/api/me/support-messages', ['subject' => 'سؤال', 'body' => 'متى يصدر التقرير؟'])->assertCreated();

        $this->assertSame(['consultation_request_submitted'], $reviewer->notifications()->get()->pluck('data.kind')->all());
        $this->assertSame('Huda', $reviewer->notifications()->first()->data['parent_name']);
        $this->assertSame(['support_message_received'], $support->notifications()->get()->pluck('data.kind')->all());
        $this->assertSame('admin-support-messages', $support->notifications()->first()->data['link']['name']);
        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());
        $this->assertSame(0, $parent->notifications()->count());

        // The staff bell reads them through the shared notifications API
        $this->as($support->createToken('s')->plainTextToken)->getJson('/api/me/notifications')->assertOk()
            ->assertJsonPath('data.unread_count', 1)->assertJsonPath('data.items.0.kind', 'support_message_received');
    }

    public function test_public_visitor_request_notifies_staff(): void
    {
        $staff = User::factory()->employee()->create();
        $staff->givePermissionTo('visitor_requests.index');

        $this->postJson('/api/visitor-requests', [
            'visitor_name' => 'سامي', 'phone' => '0790000000', 'child_name' => 'ليان',
            'child_date_of_birth' => now()->subYears(3)->toDateString(), 'child_gender' => 'female',
        ])->assertCreated();

        $this->assertSame('visitor_request_received', $staff->notifications()->first()?->data['kind']);
    }
}

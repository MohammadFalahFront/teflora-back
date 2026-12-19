<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Child;
use App\Models\ConsultationRequest;
use App\Models\SupportMessage;
use App\Models\User;
use App\Notifications\SupportMessageReplied;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Parent portal finance, support messages (both sides) and the parent's own profile. */
class ParentPortalExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
    }

    /** A fresh guard each call, so switching tokens or granting permissions takes effect. */
    private function as(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function appointment(User $parent, Child $child, string $status, float $fee, ?string $paidAt = null, string $startsAt = '2026-12-10 06:00:00'): Appointment
    {
        static $n = 0;
        $n++;
        $request = ConsultationRequest::create([
            'reference' => 'R-'.$n, 'child_id' => $child->id, 'guardian_id' => $parent->id,
            'main_concern' => 'تأخر في الكلام', 'status' => 'booked',
        ]);

        return Appointment::create([
            'reference' => 'A-'.$n, 'consultation_request_id' => $request->id, 'child_id' => $child->id,
            'guardian_id' => $parent->id, 'consultant_id' => User::factory()->employee()->create(['is_consultant' => true])->id,
            'starts_at' => $startsAt, 'ends_at' => Carbon::parse($startsAt)->addMinutes(30), 'status' => $status,
            'fee' => $fee, 'currency' => 'JOD', 'paid_at' => $paidAt, 'payment_method' => $paidAt ? 'cash' : null,
        ]);
    }

    public function test_finance_splits_due_paid_and_upcoming(): void
    {
        $parent = User::factory()->parent()->create();
        $child = Child::factory()->create(['guardian_id' => $parent->id]);
        $other = Child::factory()->create(['guardian_id' => $parent->id]);
        $this->appointment($parent, $child, 'completed', 25);                                 // due
        $this->appointment($parent, $child, 'missed', 25);                                    // due
        $this->appointment($parent, $child, 'finished', 25, '2026-12-11 08:00:00');           // paid
        $this->appointment($parent, $other, 'scheduled', 30, null, '2027-01-05 06:00:00');    // upcoming
        $this->appointment($parent, $child, 'cancelled', 25);                                 // not a charge
        $this->appointment($parent, $child, 'completed', 0);                                  // free
        $stranger = User::factory()->parent()->create();
        $this->appointment($stranger, Child::factory()->create(['guardian_id' => $stranger->id]), 'completed', 99);

        $token = $parent->createToken('t')->plainTextToken;
        $this->as($token)->getJson('/api/me/finance')->assertOk()
            ->assertJsonPath('data.currency', 'JOD')
            ->assertJsonPath('data.totals.due', 50)
            ->assertJsonPath('data.totals.paid', 25)
            ->assertJsonPath('data.totals.upcoming', 30)
            ->assertJsonPath('data.counts.due', 2)
            ->assertJsonCount(4, 'data.items');

        $this->as($token)->getJson('/api/me/finance?child_id='.$other->id)->assertOk()
            ->assertJsonPath('data.totals.due', 0)->assertJsonPath('data.totals.upcoming', 30)->assertJsonCount(1, 'data.items');

        $strangersChild = Child::where('guardian_id', $stranger->id)->value('id');
        $this->as($token)->getJson('/api/me/finance?child_id='.$strangersChild)->assertStatus(422);
    }

    public function test_parent_sends_message_and_staff_read_reply_and_filter(): void
    {
        $parent = User::factory()->parent()->create(['name' => 'Huda', 'email' => 'huda@teflora.test', 'phone' => '0791111111']);
        $child = Child::factory()->create(['guardian_id' => $parent->id]);
        $parentToken = $parent->createToken('p')->plainTextToken;

        $this->as($parentToken)->postJson('/api/me/support-messages', ['subject' => 'x', 'body' => ''])->assertStatus(422);
        $strangerChild = Child::factory()->create(['guardian_id' => User::factory()->parent()->create()->id]);
        $this->as($parentToken)->postJson('/api/me/support-messages', ['subject' => 'موعد', 'body' => 'أريد تغيير الموعد', 'child_id' => $strangerChild->id])->assertStatus(422);

        $id = $this->as($parentToken)->postJson('/api/me/support-messages', [
            'subject' => 'استفسار عن الموعد', 'body' => 'هل يمكن تغيير موعد الاستشارة؟', 'child_id' => $child->id,
        ])->assertCreated()->assertJsonPath('data.reference', 'S-00001')->assertJsonPath('data.status', 'new')
            ->assertJsonMissingPath('data.parent')->json('data.id');

        $staff = User::factory()->employee()->create(['name' => 'Rana']);
        $staffToken = $staff->createToken('s')->plainTextToken;
        $this->as($staffToken)->getJson('/api/admin/support-messages')->assertForbidden();
        $staff->givePermissionTo(['support_messages.index', 'support_messages.show', 'support_messages.reply']);

        $this->as($staffToken)->getJson('/api/admin/support-messages?search=huda@')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.parent.phone', '0791111111');
        $this->as($staffToken)->getJson('/api/admin/support-messages?status=replied')->assertOk()->assertJsonCount(0, 'data');
        $this->as($staffToken)->getJson('/api/admin/support-messages?user_id='.$parent->id.'&date_from='.now('Asia/Amman')->toDateString())->assertOk()->assertJsonCount(1, 'data');
        $this->as($staffToken)->getJson('/api/admin/support-messages/counts')->assertOk()->assertJsonPath('data.new', 1);
        $this->as($staffToken)->getJson('/api/admin/support-messages/parents')->assertOk()->assertJsonPath('data.0.name', 'Huda');

        $this->as($staffToken)->getJson("/api/admin/support-messages/{$id}")->assertOk()
            ->assertJsonPath('data.status', 'read')->assertJsonPath('data.read_by.name', 'Rana')
            ->assertJsonPath('data.parent.children_count', 1)->assertJsonPath('data.parent.children.0.id', $child->id);

        $this->as($staffToken)->postJson("/api/admin/support-messages/{$id}/reply", ['reply' => 'نعم، تواصلنا معك'])->assertOk()
            ->assertJsonPath('data.status', 'replied')->assertJsonPath('data.replied_by.name', 'Rana');
        Notification::assertSentTo($parent, SupportMessageReplied::class);

        $this->as($parentToken)->getJson('/api/me/support-messages')->assertOk()
            ->assertJsonPath('data.0.reply', 'نعم، تواصلنا معك')->assertJsonMissingPath('data.0.read_by');
        $otherParent = User::factory()->parent()->create();
        $this->as($otherParent->createToken('o')->plainTextToken)->getJson('/api/me/support-messages')->assertOk()->assertJsonCount(0, 'data');

        $this->as($staffToken)->deleteJson("/api/admin/support-messages/{$id}")->assertForbidden();
        $this->assertSame(1, SupportMessage::count());
    }

    public function test_website_contact_form_lands_in_support_messages_without_reply(): void
    {
        $this->postJson('/api/contact-messages', ['name' => 'A', 'phone' => '12', 'message' => 'hi'])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'message']);

        $this->postJson('/api/contact-messages', [
            'name' => 'سامي علي', 'phone' => '0791234567', 'email' => 'sami@example.test', 'message' => 'أريد الاستفسار عن جلسات النطق',
        ])->assertCreated();
        // A bot fills the hidden field: same answer, nothing saved.
        $this->postJson('/api/contact-messages', ['name' => 'Bot', 'phone' => '0790000000', 'message' => 'spam spam', 'website' => 'x'])->assertCreated();
        $this->assertSame(1, SupportMessage::count());

        $staff = User::factory()->employee()->create();
        $staff->givePermissionTo(['support_messages.index', 'support_messages.show', 'support_messages.reply']);
        $token = $staff->createToken('s')->plainTextToken;

        $this->as($token)->getJson('/api/admin/support-messages?source=website&search=0791234567')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.source', 'website')
            ->assertJsonPath('data.0.guest.name', 'سامي علي')
            ->assertJsonPath('data.0.guest.email', 'sami@example.test')
            ->assertJsonPath('data.0.can_reply', false)
            ->assertJsonPath('data.0.parent', null);
        $this->as($token)->getJson('/api/admin/support-messages?source=portal')->assertOk()->assertJsonCount(0, 'data');

        $id = SupportMessage::value('id');
        $this->as($token)->getJson("/api/admin/support-messages/{$id}")->assertOk()->assertJsonPath('data.status', 'read');
        $this->as($token)->postJson("/api/admin/support-messages/{$id}/reply", ['reply' => 'أهلًا'])->assertStatus(422)->assertJsonValidationErrors('reply');
        $this->as($token)->getJson('/api/admin/support-messages/parents')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_parent_updates_own_profile_and_password(): void
    {
        $parent = User::factory()->parent()->create(['email' => 'p@teflora.test', 'password' => 'old-secret-1']);
        $token = $parent->createToken('t')->plainTextToken;
        User::factory()->parent()->create(['email' => 'taken@teflora.test']);

        $this->as($token)->getJson('/api/me/profile')->assertOk()->assertJsonPath('data.email', 'p@teflora.test');
        $this->as($token)->patchJson('/api/me/profile', ['phone' => 'abc'])->assertStatus(422);
        $this->as($token)->patchJson('/api/me/profile', ['email' => 'taken@teflora.test'])->assertStatus(422);
        $this->as($token)->patchJson('/api/me/profile', [
            'name' => 'أم أحمد', 'phone' => '+962 79 000 0000', 'locale' => 'en', 'type' => 'employee', 'status' => 'inactive',
        ])->assertOk()->assertJsonPath('data.name', 'أم أحمد');
        $parent->refresh();
        $this->assertSame('parent', $parent->type->value);
        $this->assertSame('en', $parent->locale);

        $this->as($token)->putJson('/api/me/profile/password', [
            'current_password' => 'wrong', 'password' => 'new-secret-2', 'password_confirmation' => 'new-secret-2',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->as($token)->putJson('/api/me/profile/password', [
            'current_password' => 'old-secret-1', 'password' => 'new-secret-2', 'password_confirmation' => 'new-secret-2',
        ])->assertOk();

        $staff = User::factory()->employee()->create();
        $this->as($staff->createToken('s')->plainTextToken)->getJson('/api/me/profile')->assertForbidden();
    }
}

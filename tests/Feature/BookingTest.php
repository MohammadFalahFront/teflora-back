<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Child;
use App\Models\ConsultationRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AppointmentNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * "Now" is Saturday 2026-12-19 09:00 in Amman (06:00 UTC). Consultants work Sundays 09:00–11:00,
 * so the next slots are Sunday 2026-12-20 at 09:00, 09:30, 10:00 and 10:30 (Amman, UTC+3).
 */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config(['booking.timezone' => 'Asia/Amman']);
        Carbon::setTestNow('2026-12-19 06:00:00');
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function consultant(string $name = 'Dr Sara'): User
    {
        $user = User::factory()->employee()->create(['name' => $name, 'is_consultant' => true]);
        $user->workingHours()->create(['weekday' => 0, 'start_time' => '09:00', 'end_time' => '11:00']);

        return $user;
    }

    /** An accepted request, ready to book. */
    private function accepted(?User $parent = null): ConsultationRequest
    {
        $parent ??= User::factory()->parent()->create();
        $child = Child::factory()->create(['guardian_id' => $parent->id]);

        return ConsultationRequest::create([
            'reference' => 'R-'.$child->id, 'child_id' => $child->id, 'guardian_id' => $parent->id,
            'main_concern' => 'تأخر في الكلام', 'status' => 'accepted',
        ]);
    }

    private function book(ConsultationRequest $request, string $time)
    {
        Sanctum::actingAs($request->guardian);

        return $this->postJson("/api/me/consultation-requests/{$request->id}/appointment", ['starts_at' => $time]);
    }

    private function admin(?array $permissions = null): User
    {
        $user = User::factory()->employee()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_parent_sees_free_slots_without_days_off(): void
    {
        $c = $this->consultant();
        Sanctum::actingAs(User::factory()->parent()->create());

        $this->getJson('/api/me/appointment-slots')->assertOk()
            ->assertJsonPath('data.days.0.date', '2026-12-20')
            ->assertJsonPath('data.days.0.times', ['09:00', '09:30', '10:00', '10:30'])
            ->assertJsonCount(5, 'data.days'); // five Sundays within 30 days

        $c->daysOff()->create(['date' => '2026-12-20']);
        $this->getJson('/api/me/appointment-slots')->assertJsonPath('data.days.0.date', '2026-12-27');
    }

    public function test_parent_books_a_slot(): void
    {
        $c = $this->consultant();
        $request = $this->accepted();

        $this->book($request, '2026-12-20 09:00')->assertCreated()
            ->assertJsonPath('data.reference', 'A-00001')
            ->assertJsonPath('data.status', 'scheduled')
            ->assertJsonPath('data.local.time', '09:00')
            ->assertJsonPath('data.starts_at', '2026-12-20T06:00:00+00:00')
            ->assertJsonPath('data.consultant.id', $c->id)
            ->assertJsonPath('data.parent_can_change', true);

        $this->assertSame('booked', $request->refresh()->status->value);
        Notification::assertSentTo($request->guardian, AppointmentNotification::class);

        $this->getJson('/api/me/appointment-slots')->assertJsonPath('data.days.0.times', ['09:30', '10:00', '10:30']);
        $this->book($request, '2026-12-20 09:30')->assertStatus(409)->assertJsonPath('reason', 'not_bookable');
        $this->getJson("/api/me/consultation-requests/{$request->id}")->assertJsonPath('data.appointment.local.time', '09:00');
    }

    public function test_each_time_goes_to_a_free_consultant(): void
    {
        $sara = $this->consultant('Sara');
        $omar = $this->consultant('Omar');

        $first = $this->book($this->accepted(), '2026-12-20 10:00')->assertCreated()->json('data.consultant.id');
        $second = $this->book($this->accepted(), '2026-12-20 10:00')->assertCreated()->json('data.consultant.id');
        $this->assertEqualsCanonicalizing([$sara->id, $omar->id], [$first, $second]);

        $this->book($this->accepted(), '2026-12-20 10:00')->assertStatus(409)->assertJsonPath('reason', 'slot_unavailable');
        $this->book($this->accepted(), '2026-12-20 12:00')->assertStatus(409); // outside hours
        $this->book($this->accepted(), '2026-12-20 10:15')->assertStatus(422); // not on the half hour
    }

    public function test_parent_chooses_a_consultant_and_books_only_their_working_hours(): void
    {
        $sara = $this->consultant('Sara'); // Sundays 09:00-11:00
        $omar = User::factory()->employee()->create(['name' => 'Omar', 'is_consultant' => true]);
        $omar->workingHours()->create(['weekday' => 0, 'start_time' => '10:00', 'end_time' => '12:00']);
        User::factory()->employee()->create(['name' => 'No hours', 'is_consultant' => true]);
        $inactive = $this->consultant('Inactive');
        $inactive->update(['status' => 'inactive']);

        Sanctum::actingAs(User::factory()->parent()->create());
        $this->getJson('/api/me/appointment-slots')->assertOk()
            ->assertJsonPath('data.consultants.*.id', [$omar->id, $sara->id])
            ->assertJsonPath('data.consultants.0.first_date', '2026-12-20')
            ->assertJsonPath('data.days.0.times', ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30']);
        $this->getJson("/api/me/appointment-slots?consultant_id={$omar->id}")->assertOk()
            ->assertJsonCount(2, 'data.consultants')
            ->assertJsonPath('data.days.0.times', ['10:00', '10:30', '11:00', '11:30']);
        $this->getJson("/api/me/appointment-slots?consultant_id={$inactive->id}")->assertJsonPath('data.days', []);

        $book = function (User $consultant, string $time) {
            $request = $this->accepted();
            Sanctum::actingAs($request->guardian);

            return $this->postJson("/api/me/consultation-requests/{$request->id}/appointment", ['starts_at' => $time, 'consultant_id' => $consultant->id]);
        };
        // Sara is free then, but the parent chose Omar, who is not working yet.
        $book($omar, '2026-12-20 09:00')->assertStatus(409)->assertJsonPath('reason', 'slot_unavailable');
        $book($inactive, '2026-12-20 09:00')->assertStatus(409);
        $book($omar, '2026-12-20 10:00')->assertCreated()->assertJsonPath('data.consultant.id', $omar->id);
        // Taken now, although Sara is still free at that time.
        $book($omar, '2026-12-20 10:00')->assertStatus(409);
        $this->getJson("/api/me/appointment-slots?consultant_id={$omar->id}")->assertJsonPath('data.days.0.times', ['10:30', '11:00', '11:30']);
        $book($sara, '2026-12-20 10:00')->assertCreated()->assertJsonPath('data.consultant.id', $sara->id);
    }

    public function test_parent_reschedules_and_cancels_up_to_24_hours_before(): void
    {
        $this->consultant();
        $request = $this->accepted();
        $id = $this->book($request, '2026-12-20 10:00')->json('data.id');

        $this->patchJson("/api/me/appointments/{$id}", ['starts_at' => '2026-12-27 09:00'])->assertOk()
            ->assertJsonPath('data.local.date', '2026-12-27')->assertJsonPath('data.reschedule_count', 1);

        Carbon::setTestNow('2026-12-26 08:00:00'); // 23 hours before
        $this->patchJson("/api/me/appointments/{$id}", ['starts_at' => '2026-12-27 10:00'])->assertStatus(409)->assertJsonPath('reason', 'too_late_to_change');
        $this->postJson("/api/me/appointments/{$id}/cancel")->assertStatus(409);

        Carbon::setTestNow('2026-12-19 06:00:00');
        $this->postJson("/api/me/appointments/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame('accepted', $request->refresh()->status->value);

        // Another parent cannot touch it.
        Sanctum::actingAs(User::factory()->parent()->create());
        $this->getJson("/api/me/appointments/{$id}")->assertNotFound();
    }

    public function test_staff_cancel_postpone_missed_and_payment(): void
    {
        $c = $this->consultant();
        $request = $this->accepted();
        $id = $this->book($request, '2026-12-20 09:00')->json('data.id');
        $this->admin();

        $this->postJson("/api/admin/appointments/{$id}/missed")->assertStatus(409)->assertJsonPath('reason', 'not_started_yet');
        $this->postJson("/api/admin/appointments/{$id}/payment", ['method' => 'cash'])->assertOk()
            ->assertJsonPath('data.paid', true)->assertJsonPath('data.payment_method', 'cash');
        $this->postJson("/api/admin/appointments/{$id}/payment", ['method' => null])->assertOk()->assertJsonPath('data.paid', false);
        // Booked before any fee was set: the amount comes with the payment, in the centre's currency.
        $this->assertNull(Appointment::find($id)->fee);
        $this->postJson("/api/admin/appointments/{$id}/payment", ['method' => 'card', 'fee' => 15])->assertOk()
            ->assertJsonPath('data.paid', true)->assertJsonPath('data.fee', 15)->assertJsonPath('data.currency', 'JOD');
        $this->postJson("/api/admin/appointments/{$id}/payment", ['method' => null])->assertOk()->assertJsonPath('data.fee', 15);
        $this->postJson("/api/admin/appointments/{$id}/payment", ['method' => 'cash', 'fee' => -1])->assertStatus(422);

        // Postponed: the time is freed; the parent picks a new one even within 24 hours.
        $this->postJson("/api/admin/appointments/{$id}/postpone", ['reason' => 'ظرف طارئ'])->assertOk()->assertJsonPath('data.status', 'postponed');
        Sanctum::actingAs($request->guardian);
        $this->getJson('/api/me/appointment-slots')->assertJsonPath('data.days.0.times.0', '09:00');
        $this->patchJson("/api/me/appointments/{$id}", ['starts_at' => '2026-12-20 10:30'])->assertOk()->assertJsonPath('data.status', 'scheduled');

        $this->admin();
        $this->postJson("/api/admin/appointments/{$id}/cancel", [])->assertStatus(422);
        $this->postJson("/api/admin/appointments/{$id}/cancel", ['reason' => 'سفر المستشار'])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.status_reason', 'سفر المستشار');
        $this->assertSame('accepted', $request->refresh()->status->value);

        // No-show after the time.
        $id2 = $this->book($request, '2026-12-20 09:00')->json('data.id');
        Carbon::setTestNow('2026-12-20 06:10:00');
        $this->admin();
        $this->postJson("/api/admin/appointments/{$id2}/missed")->assertOk()->assertJsonPath('data.status', 'missed');
    }

    public function test_staff_reschedule_to_any_free_half_hour(): void
    {
        $sara = $this->consultant('Sara');
        $omar = $this->consultant('Omar');
        $id = $this->book($this->accepted(), '2026-12-20 09:00')->json('data.id');
        $other = $this->book($this->accepted(), '2026-12-20 09:00')->json('data');
        $this->admin();

        // Outside working hours is allowed for staff.
        $this->postJson("/api/admin/appointments/{$id}/reschedule", ['starts_at' => '2026-12-21 13:00'])->assertOk()
            ->assertJsonPath('data.local.date', '2026-12-21')->assertJsonPath('data.local.time', '13:00');
        // But not on top of another appointment of the same consultant.
        $this->postJson("/api/admin/appointments/{$id}/reschedule", ['starts_at' => '2026-12-20 09:00', 'consultant_id' => $other['consultant']['id']])
            ->assertStatus(409)->assertJsonPath('reason', 'slot_unavailable');

        $this->getJson('/api/admin/appointments/slots?date=2026-12-20')->assertOk()
            ->assertJsonPath('data.0.time', '09:00')->assertJsonCount(1, 'data.0.consultants'); // one of two is busy at 09:00
    }

    public function test_custom_time_requests_are_gone(): void
    {
        $request = $this->accepted();
        Sanctum::actingAs($request->guardian);
        $this->postJson("/api/me/consultation-requests/{$request->id}/custom-time", ['preferred_times' => 'مساءً'])->assertNotFound();
        $this->assertFalse(Schema::hasTable('appointment_requests'));
        $this->getJson("/api/me/consultation-requests/{$request->id}")->assertOk()->assertJsonMissingPath('data.custom_time_request');
    }

    public function test_reminder_is_sent_once_within_24_hours(): void
    {
        $this->consultant();
        $request = $this->accepted();
        $this->book($request, '2026-12-27 09:00');
        Notification::fake();

        $this->artisan('appointments:send-reminders')->assertSuccessful();
        Notification::assertNothingSent(); // a week away

        Carbon::setTestNow('2026-12-26 08:00:00');
        $this->artisan('appointments:send-reminders')->assertSuccessful();
        $this->artisan('appointments:send-reminders')->assertSuccessful();
        Notification::assertSentToTimes($request->guardian, AppointmentNotification::class, 1);
    }

    public function test_fee_is_copied_and_list_filters(): void
    {
        $sara = $this->consultant('Sara');
        $omar = $this->consultant('Omar');
        $this->admin();
        $this->putJson('/api/admin/booking-settings', ['consultation_fee' => 25, 'currency' => 'jod'])->assertOk()
            ->assertJsonPath('data.consultation_fee', 25)->assertJsonPath('data.currency', 'JOD');
        // A setting is keyed by text: MySQL refuses that in the log's integer subject_id, so it stays empty.
        $this->assertDatabaseHas('activity_logs', ['subject_type' => (new \App\Models\Setting)->getMorphClass(), 'subject_id' => null, 'subject_label' => 'booking.consultation_fee']);
        $this->assertDatabaseMissing('activity_logs', ['subject_id' => 'booking.consultation_fee']);
        $this->putJson('/api/admin/booking-settings', ['consultation_fee' => 30, 'currency' => 'JOD'])->assertOk();
        $this->assertSame(2, \App\Models\ActivityLog::where('subject_label', 'booking.consultation_fee')->count());
        $this->putJson('/api/admin/booking-settings', ['consultation_fee' => 25, 'currency' => 'JOD'])->assertOk();

        $a = $this->book($this->accepted(), '2026-12-20 09:00')->assertJsonPath('data.fee', 25)->json('data');
        $this->book($this->accepted(), '2026-12-27 09:00');

        $this->admin(['appointments.index']);
        $this->getJson('/api/admin/appointments')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.local.date', '2026-12-20');
        $this->getJson('/api/admin/appointments?date_from=2026-12-21')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/admin/appointments?consultant_id={$a['consultant']['id']}")->assertJsonPath('meta.total', 1 + (int) ($a['consultant']['id'] === Appointment::latest('id')->first()->consultant_id));
        $this->getJson('/api/admin/appointments?status=cancelled')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/admin/appointments?search=A-00001')->assertJsonPath('meta.total', 1);
        $this->putJson('/api/admin/booking-settings', ['currency' => 'JOD'])->assertForbidden();
    }
}

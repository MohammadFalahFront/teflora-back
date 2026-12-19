<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Child;
use App\Models\ConsultationRequest;
use App\Models\User;
use App\Notifications\ConsultationCompletedNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The appointment is Sunday 2026-12-20 09:00 in Amman (06:00 UTC); "now" moves around it. */
class ConsultationTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/consultations';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config(['booking.timezone' => 'Asia/Amman']);
        Carbon::setTestNow('2026-12-20 05:40:00'); // 20 minutes before
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function consultant(string $name = 'Dr Sara'): User
    {
        return User::factory()->employee()->create(['name' => $name, 'is_consultant' => true]);
    }

    private function appointment(User $consultant, string $startsAt = '2026-12-20 06:00:00'): Appointment
    {
        $parent = User::factory()->parent()->create();
        $child = Child::factory()->create(['guardian_id' => $parent->id]);
        $request = ConsultationRequest::create([
            'reference' => 'R-'.$child->id, 'child_id' => $child->id, 'guardian_id' => $parent->id,
            'main_concern' => 'تأخر في الكلام', 'status' => 'booked',
        ]);

        return Appointment::create([
            'reference' => 'A-'.$child->id, 'consultation_request_id' => $request->id, 'child_id' => $child->id,
            'guardian_id' => $parent->id, 'consultant_id' => $consultant->id, 'starts_at' => $startsAt,
            'ends_at' => Carbon::parse($startsAt)->addMinutes(30), 'status' => 'scheduled', 'currency' => 'JOD',
        ]);
    }

    private function resultBody(array $overrides = []): array
    {
        return [
            'health' => 'السمع والنظر سليمان، يُنصح بفحص لوز.',
            'consultant_recommendations' => 'جلسات نطق مرتين أسبوعيًا.',
            'home_recommendations' => ['اقرأ له قصة كل يوم', '  ', 'قلّل وقت الشاشة'],
            'notes' => 'تعاون جيد خلال الجلسة.',
            ...$overrides,
        ];
    }

    public function test_consultant_sees_only_own_and_view_all_sees_everyone(): void
    {
        $sara = $this->consultant();
        $omar = $this->consultant('Dr Omar');
        $this->appointment($sara);
        $this->appointment($omar, '2026-12-20 06:30:00');

        Sanctum::actingAs($sara);
        $this->getJson(self::URL)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.consultant.id', $sara->id);
        $this->getJson(self::URL.'?consultant_id='.$omar->id)->assertJsonCount(1, 'data')->assertJsonPath('data.0.consultant.id', $sara->id);

        $other = Appointment::where('consultant_id', $omar->id)->first();
        $this->getJson(self::URL."/{$other->id}")->assertForbidden()->assertJsonPath('reason', 'not_your_consultation');

        $viewer = User::factory()->employee()->create();
        $viewer->givePermissionTo('consultations.view_all');
        Sanctum::actingAs($viewer);
        $this->getJson(self::URL)->assertJsonCount(2, 'data');
        $this->getJson(self::URL."/{$other->id}")->assertOk()->assertJsonPath('data.can.start', false);
        $this->postJson(self::URL."/{$other->id}/start")->assertForbidden();

        Sanctum::actingAs(User::factory()->employee()->create());
        $this->getJson(self::URL)->assertForbidden();
    }

    public function test_consultation_can_start_early_or_late(): void
    {
        $sara = $this->consultant();
        Sanctum::actingAs($sara);

        // Two hours early: allowed, marked early.
        $early = $this->appointment($sara);
        Carbon::setTestNow('2026-12-20 04:00:00');
        $this->postJson(self::URL."/{$early->id}/start")->assertOk()->assertJsonPath('data.appointment.status', 'in_progress');

        // After it ended: still allowed, marked late.
        $late = $this->appointment($sara, '2026-12-20 08:00:00');
        Carbon::setTestNow('2026-12-20 09:00:00');
        $this->getJson(self::URL."/{$late->id}")->assertOk()
            ->assertJsonPath('data.can.start', true)->assertJsonPath('data.can.timing', 'late');
        $this->postJson(self::URL."/{$late->id}/start")->assertOk()
            ->assertJsonPath('data.appointment.status', 'in_progress')->assertJsonPath('data.can.timing', null);
    }

    public function test_full_consultation_flow(): void
    {
        $sara = $this->consultant();
        $appointment = $this->appointment($sara);
        Sanctum::actingAs($sara);

        // It may start any time; the page is told when that is off its time (the window opens 30 minutes before).
        Carbon::setTestNow('2026-12-20 05:20:00');
        $this->getJson(self::URL."/{$appointment->id}")->assertOk()
            ->assertJsonPath('data.can.start', true)->assertJsonPath('data.can.timing', 'early');
        Carbon::setTestNow('2026-12-20 05:40:00');
        $this->getJson(self::URL."/{$appointment->id}")->assertOk()
            ->assertJsonPath('data.can.start', true)
            ->assertJsonPath('data.can.timing', 'on_time')
            ->assertJsonPath('data.request.main_concern', 'تأخر في الكلام')
            ->assertJsonPath('data.child.id', $appointment->child_id);
        $this->postJson(self::URL."/{$appointment->id}/start")->assertOk()
            ->assertJsonPath('data.appointment.status', 'in_progress')
            ->assertJsonPath('data.can.finish', true);

        // Draft: the parent does not see it yet.
        $this->patchJson(self::URL."/{$appointment->id}", ['health' => 'مسودة'])->assertOk()
            ->assertJsonPath('data.appointment.consultation.health', 'مسودة')
            ->assertJsonPath('data.appointment.consultation.finished', false);
        Sanctum::actingAs($appointment->guardian);
        $this->getJson("/api/me/appointments/{$appointment->id}")->assertJsonPath('data.consultation', null);
        $this->getJson("/api/me/consultations/{$appointment->id}")->assertNotFound();

        // Finishing needs the assessment decision and some result.
        Sanctum::actingAs($sara);
        $this->postJson(self::URL."/{$appointment->id}/finish", $this->resultBody())->assertStatus(422)->assertJsonValidationErrors('needs_assessment');
        $this->postJson(self::URL."/{$appointment->id}/finish", ['health' => '', 'needs_assessment' => false])
            ->assertStatus(422)->assertJsonPath('reason', 'empty_result');
        $this->postJson(self::URL."/{$appointment->id}/finish", $this->resultBody(['needs_assessment' => true, 'assessment_note' => 'تأخر لغوي واضح']))->assertOk()
            ->assertJsonPath('data.appointment.status', 'completed')
            ->assertJsonPath('data.appointment.consultation.home_recommendations', ['اقرأ له قصة كل يوم', 'قلّل وقت الشاشة'])
            ->assertJsonPath('data.appointment.consultation.needs_assessment', true)
            ->assertJsonPath('data.can.finish', false)
            ->assertJsonPath('data.can.edit', true);
        $this->assertSame('closed', $appointment->consultationRequest->refresh()->status->value);
        Notification::assertSentTo($appointment->guardian, ConsultationCompletedNotification::class);

        // A later correction keeps the decision and cannot empty the result.
        $this->patchJson(self::URL."/{$appointment->id}", ['notes' => 'ملاحظة مصححة', 'needs_assessment' => null])->assertOk()
            ->assertJsonPath('data.appointment.consultation.notes', 'ملاحظة مصححة')
            ->assertJsonPath('data.appointment.consultation.needs_assessment', true);
        $this->patchJson(self::URL."/{$appointment->id}", ['health' => null, 'consultant_recommendations' => null, 'home_recommendations' => [], 'notes' => null])
            ->assertStatus(422)->assertJsonPath('reason', 'empty_result');

        // The parent sees the result in their consultations and in the child's details.
        Sanctum::actingAs($appointment->guardian);
        $this->getJson('/api/me/consultations')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.consultation.notes', 'ملاحظة مصححة');
        $this->getJson("/api/me/appointments/{$appointment->id}")->assertOk()
            ->assertJsonPath('data.consultation.notes', 'ملاحظة مصححة')->assertJsonPath('data.consultation.finished', true);
        $this->getJson('/api/me/appointments')->assertOk()->assertJsonPath('data.0.consultation.needs_assessment', true);
        $this->getJson("/api/me/children/{$appointment->child_id}")->assertOk()
            ->assertJsonPath('data.appointments.0.consultation.needs_assessment', true)
            ->assertJsonPath('data.consultation_requests.0.status', 'closed');
    }

    public function test_only_the_own_consultant_conducts_and_status_rules(): void
    {
        $sara = $this->consultant();
        $appointment = $this->appointment($sara);

        Sanctum::actingAs($this->consultant('Dr Omar'));
        $this->postJson(self::URL."/{$appointment->id}/start")->assertForbidden();

        Sanctum::actingAs($sara);
        $this->patchJson(self::URL."/{$appointment->id}", ['health' => 'x'])->assertStatus(409)->assertJsonPath('reason', 'wrong_status');
        $this->postJson(self::URL."/{$appointment->id}/missed")->assertStatus(409); // not started yet

        Carbon::setTestNow('2026-12-20 06:20:00');
        $this->postJson(self::URL."/{$appointment->id}/missed", ['reason' => 'لم يحضر'])->assertOk()
            ->assertJsonPath('data.appointment.status', 'missed');
        $this->postJson(self::URL."/{$appointment->id}/start")->assertStatus(409)->assertJsonPath('reason', 'wrong_status');
        $this->assertSame('accepted', $appointment->consultationRequest->refresh()->status->value);
    }

    public function test_history_shows_earlier_consultations_of_the_child(): void
    {
        $sara = $this->consultant();
        $first = $this->appointment($sara);
        Sanctum::actingAs($sara);
        $this->postJson(self::URL."/{$first->id}/start")->assertOk();
        $this->postJson(self::URL."/{$first->id}/finish", $this->resultBody(['needs_assessment' => false]))->assertOk();

        $request = ConsultationRequest::create([
            'reference' => 'R-2', 'child_id' => $first->child_id, 'guardian_id' => $first->guardian_id,
            'main_concern' => 'متابعة', 'status' => 'booked',
        ]);
        $second = Appointment::create([
            'reference' => 'A-2', 'consultation_request_id' => $request->id, 'child_id' => $first->child_id,
            'guardian_id' => $first->guardian_id, 'consultant_id' => $sara->id, 'starts_at' => '2026-12-27 06:00:00',
            'ends_at' => '2026-12-27 06:30:00', 'status' => 'scheduled', 'currency' => 'JOD',
        ]);

        $this->getJson(self::URL."/{$second->id}")->assertOk()
            ->assertJsonCount(1, 'data.history')
            ->assertJsonPath('data.history.0.consultation.notes', 'تعاون جيد خلال الجلسة.')
            ->assertJsonPath('data.can.start', true)->assertJsonPath('data.can.timing', 'early');
    }
}

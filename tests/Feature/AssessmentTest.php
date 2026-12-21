<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Assessment;
use App\Models\Child;
use App\Models\Consultation;
use App\Models\ConsultationRequest;
use App\Models\MilestoneDomain;
use App\Models\MilestoneItem;
use App\Models\MilestoneLevel;
use App\Models\User;
use App\Notifications\AssessmentNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** A small bank: two milestones per level in one domain. "Now" is 2026-12-20 08:40 in Amman (05:40 UTC). */
class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/assessments';

    /** @var array<int, list<int>> level number => item ids */
    private array $items = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config(['booking.timezone' => 'Asia/Amman']);
        Carbon::setTestNow('2026-12-20 05:40:00');
        Notification::fake();

        $domain = MilestoneDomain::create(['name' => 'الطلب', 'symbol' => 'Mand', 'display_order' => 1]);
        foreach (MilestoneLevel::orderBy('number')->get() as $level) {
            foreach ([1, 2] as $n) {
                $this->items[$level->number][] = MilestoneItem::create([
                    'level_id' => $level->id, 'domain_id' => $domain->id, 'display_order' => $n,
                    'wording' => [
                        'male' => ['title' => "يطلب {{name}} شيئًا {$level->number}-{$n}", 'strength' => "{{name}} يطلب {$level->number}-{$n}",
                            'half_strength' => 'نصف قوة', 'half_weakness' => 'نصف ضعف', 'zero_weakness' => "لا يطلب {$level->number}-{$n}", 'practice' => 'تدريب'],
                        'female' => ['title' => "تطلب {{name}} شيئًا {$level->number}-{$n}", 'strength' => "{{name}} تطلب {$level->number}-{$n}",
                            'half_strength' => 'نصف قوة', 'half_weakness' => 'نصف ضعف', 'zero_weakness' => "لا تطلب {$level->number}-{$n}", 'practice' => 'تدريب'],
                    ],
                ])->id;
            }
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function specialist(string $name = 'Huda'): User
    {
        return User::factory()->employee()->create(['name' => $name, 'is_specialist' => true]);
    }

    private function staff(): User
    {
        $user = User::factory()->employee()->create();
        $user->givePermissionTo(['assessments.create', 'assessments.update', 'assessments.view_all']);

        return $user;
    }

    /** A child whose finished consultation says "needs assessment". */
    private function consultation(): Consultation
    {
        $consultant = User::factory()->employee()->create(['is_consultant' => true]);
        $parent = User::factory()->parent()->create();
        $child = Child::factory()->create(['guardian_id' => $parent->id, 'first_name' => 'Ali', 'gender' => 'male']);
        $request = ConsultationRequest::create([
            'reference' => 'R-'.$child->id, 'child_id' => $child->id, 'guardian_id' => $parent->id, 'main_concern' => 'كلام', 'status' => 'closed',
        ]);
        $appointment = Appointment::create([
            'reference' => 'A-'.$child->id, 'consultation_request_id' => $request->id, 'child_id' => $child->id, 'guardian_id' => $parent->id,
            'consultant_id' => $consultant->id, 'starts_at' => '2026-12-10 06:00:00', 'ends_at' => '2026-12-10 06:30:00',
            'status' => 'completed', 'currency' => 'JOD',
        ]);

        return Consultation::create([
            'appointment_id' => $appointment->id, 'child_id' => $child->id, 'consultant_id' => $consultant->id,
            'health' => 'سليم', 'needs_assessment' => true, 'assessment_note' => 'تقييم Milestone', 'started_at' => now(), 'finished_at' => now(),
        ]);
    }

    private function book(Consultation $consultation, User $specialist, string $at = '2026-12-20 09:00'): Assessment
    {
        Sanctum::actingAs($this->staff());
        $id = $this->postJson(self::URL, [
            'child_id' => $consultation->child_id, 'consultation_id' => $consultation->id, 'specialist_id' => $specialist->id, 'starts_at' => $at,
        ])->assertCreated()->json('data.id');

        return Assessment::findOrFail($id);
    }

    /** @param array<int, float> $scores item id => score */
    private function answer(Assessment $assessment, array $scores)
    {
        return $this->putJson(self::URL."/{$assessment->id}/answers", [
            'answers' => collect($scores)->map(fn ($score, $id) => ['item_id' => $id, 'score' => $score])->values()->all(),
        ]);
    }

    private function levelId(int $number): int
    {
        return MilestoneLevel::where('number', $number)->value('id');
    }

    public function test_waiting_list_and_booking(): void
    {
        $consultation = $this->consultation();
        $huda = $this->specialist();
        $staff = $this->staff();
        Sanctum::actingAs($staff);

        $this->getJson(self::URL.'/waiting')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.child.id', $consultation->child_id)->assertJsonPath('data.0.assessment_note', 'تقييم Milestone');
        $this->getJson('/api/admin/specialists/options')->assertOk()->assertJsonPath('data.0.id', $huda->id);

        // Not a specialist / in the past
        $consultant = User::factory()->employee()->create(['is_consultant' => true]);
        $this->postJson(self::URL, ['child_id' => $consultation->child_id, 'specialist_id' => $consultant->id, 'starts_at' => '2026-12-20 09:00'])
            ->assertStatus(422)->assertJsonPath('reason', 'not_specialist');
        $this->postJson(self::URL, ['child_id' => $consultation->child_id, 'specialist_id' => $huda->id, 'starts_at' => '2026-12-20 08:00'])
            ->assertStatus(422)->assertJsonPath('reason', 'past_time');

        $assessment = $this->book($consultation, $huda);
        $this->assertSame('M-'.str_pad((string) $assessment->id, 5, '0', STR_PAD_LEFT), $assessment->reference);
        Notification::assertSentTo($consultation->child->guardian, AssessmentNotification::class);

        Sanctum::actingAs($staff);
        $this->getJson(self::URL.'/waiting')->assertJsonCount(0, 'data');
        // One open assessment per child; the specialist's hour is taken
        $this->postJson(self::URL, ['child_id' => $consultation->child_id, 'specialist_id' => $huda->id, 'starts_at' => '2026-12-21 09:00'])
            ->assertStatus(409)->assertJsonPath('reason', 'open_assessment_exists');
        $other = $this->consultation();
        $this->postJson(self::URL, ['child_id' => $other->child_id, 'specialist_id' => $huda->id, 'starts_at' => '2026-12-20 09:30'])
            ->assertStatus(409)->assertJsonPath('reason', 'slot_unavailable');

        // Free times skip the booked hour
        $huda->workingHours()->create(['weekday' => 0, 'start_time' => '09:00', 'end_time' => '12:00']);
        $this->getJson(self::URL."/slots?specialist_id={$huda->id}&date=2026-12-20")->assertOk()
            ->assertJsonPath('data.times', ['10:00', '10:30', '11:00']);

        // Move, postpone, cancel
        $this->postJson(self::URL."/{$assessment->id}/reschedule", ['starts_at' => '2026-12-20 10:00'])->assertOk()->assertJsonPath('data.local.time', '10:00');
        $this->postJson(self::URL."/{$assessment->id}/postpone", ['reason' => 'سفر'])->assertOk()->assertJsonPath('data.status', 'postponed');
        $this->postJson(self::URL."/{$assessment->id}/cancel", [])->assertStatus(422);
        $this->postJson(self::URL."/{$assessment->id}/cancel", ['reason' => 'طلب الأهل'])->assertOk()->assertJsonPath('data.status', 'cancelled');
        // A cancelled one puts the child back on the waiting list
        $this->getJson(self::URL.'/waiting')->assertJsonCount(2, 'data');

        // A parent cannot book
        Sanctum::actingAs($consultation->child->guardian);
        $this->postJson(self::URL, ['child_id' => $consultation->child_id, 'specialist_id' => $huda->id, 'starts_at' => '2026-12-22 09:00'])->assertForbidden();
    }

    public function test_assessment_fee_payment_and_parent_finance(): void
    {
        // The fee is set beside the consultation fee and copied on booking.
        $admin = User::factory()->employee()->create();
        $admin->givePermissionTo(['booking_settings.update', 'assessments.payment', 'assessments.view_all']);
        Sanctum::actingAs($admin);
        $this->putJson('/api/admin/booking-settings', ['consultation_fee' => 15, 'assessment_fee' => 40, 'currency' => 'JOD'])->assertOk()
            ->assertJsonPath('data.assessment_fee', 40)->assertJsonPath('data.consultation_fee', 15);
        $this->getJson('/api/admin/booking-settings')->assertJsonPath('data.assessment_fee', 40);

        $consultation = $this->consultation();
        $assessment = $this->book($consultation, $this->specialist());
        $this->assertSame('40.00', $assessment->fee);
        $this->assertSame('JOD', $assessment->currency);

        // A later change does not touch booked assessments.
        Sanctum::actingAs($admin);
        $this->putJson('/api/admin/booking-settings', ['consultation_fee' => 15, 'assessment_fee' => 50, 'currency' => 'JOD'])->assertOk();
        $this->assertSame('40.00', $assessment->refresh()->fee);

        // The parent sees it as upcoming, then paid with its details.
        Sanctum::actingAs($assessment->guardian);
        $this->getJson('/api/me/finance')->assertOk()
            ->assertJsonPath('data.totals.upcoming', 40)
            ->assertJsonPath('data.items.0.kind', 'assessment')
            ->assertJsonPath('data.items.0.reference', $assessment->reference)
            ->assertJsonPath('data.items.0.payment_status', 'upcoming');

        Sanctum::actingAs($admin);
        $this->getJson(self::URL."/{$assessment->id}")->assertOk()->assertJsonPath('data.can.payment', true)->assertJsonPath('data.assessment.paid', false);
        $this->postJson(self::URL."/{$assessment->id}/payment", ['method' => 'cash', 'fee' => 35])->assertOk()
            ->assertJsonPath('data.assessment.paid', true)
            ->assertJsonPath('data.assessment.fee', 35)
            ->assertJsonPath('data.assessment.payment_method', 'cash')
            ->assertJsonPath('data.assessment.paid_by.id', $admin->id);

        Sanctum::actingAs($assessment->guardian);
        $this->getJson('/api/me/finance')->assertOk()
            ->assertJsonPath('data.totals.paid', 35)
            ->assertJsonPath('data.items.0.payment_status', 'paid')
            ->assertJsonPath('data.items.0.payment_method', 'cash');

        // Undo; and a specialist without the permission cannot record it.
        Sanctum::actingAs($admin);
        $this->postJson(self::URL."/{$assessment->id}/payment", ['method' => null])->assertOk()->assertJsonPath('data.assessment.paid', false);
        Sanctum::actingAs($this->specialist());
        $this->postJson(self::URL."/{$assessment->id}/payment", ['method' => 'cash'])->assertForbidden();
    }

    public function test_assessment_can_start_after_its_time(): void
    {
        $huda = $this->specialist();
        $assessment = $this->book($this->consultation(), $huda);

        // Its time ended two hours ago: still allowed, marked late.
        Carbon::setTestNow('2026-12-20 09:00:00');
        Sanctum::actingAs($huda);
        $this->getJson(self::URL."/{$assessment->id}")->assertOk()
            ->assertJsonPath('data.can.start', true)->assertJsonPath('data.can.timing', 'late');
        $this->postJson(self::URL."/{$assessment->id}/start", ['mode' => 'new', 'color' => '36B37E'])->assertOk()
            ->assertJsonPath('data.assessment.status', 'in_progress')->assertJsonPath('data.can.timing', null);
    }

    public function test_full_assessment_then_continue_like_sawa(): void
    {
        $consultation = $this->consultation();
        $huda = $this->specialist();
        $assessment = $this->book($consultation, $huda);
        [$a1, $a2] = $this->items[1];
        [$b1, $b2] = $this->items[2];
        [$c1, $c2] = $this->items[3];

        Sanctum::actingAs($huda);
        $this->getJson(self::URL."/{$assessment->id}")->assertOk()->assertJsonPath('data.can.start', true)->assertJsonPath('data.start_options.last', null);
        $this->postJson(self::URL."/{$assessment->id}/start", ['mode' => 'continue', 'color' => '00B8D9'])->assertStatus(422)->assertJsonPath('reason', 'nothing_to_continue');
        $this->postJson(self::URL."/{$assessment->id}/start", ['mode' => 'new', 'color' => '00B8D9'])->assertOk()
            ->assertJsonPath('data.assessment.status', 'in_progress')->assertJsonPath('data.levels.0.domains.0.items.0.title', 'يطلب Ali شيئًا 1-1')
            ->assertJsonPath('data.levels.1.domains.0.items.0.number', 6);

        // Levels 1 and 2 today
        $this->answer($assessment, [$a1 => 1, $a2 => 0.5, $b1 => 0])->assertOk();
        $this->postJson(self::URL."/{$assessment->id}/finish", ['level_ids' => [$this->levelId(1), $this->levelId(2)]])
            ->assertStatus(422)->assertJsonPath('reason', 'unanswered');
        $this->answer($assessment, [$b2 => 1])->assertOk();
        $this->postJson(self::URL."/{$assessment->id}/finish", ['level_ids' => [$this->levelId(1), $this->levelId(2)]])
            ->assertStatus(422)->assertJsonPath('reason', 'decision_required');
        $this->postJson(self::URL."/{$assessment->id}/finish", ['level_ids' => [$this->levelId(1), $this->levelId(2)], 'close' => false])->assertOk()
            ->assertJsonPath('data.assessment.status', 'incomplete')->assertJsonPath('data.can.resume', true);

        // The partial result: the chart's boxes and the summary in the child's words
        $result = $this->getJson(self::URL."/{$assessment->id}/result")->assertOk()->assertJsonCount(2, 'data.levels');
        $result->assertJsonPath('data.levels.0.score', 1.5)->assertJsonPath('data.levels.0.domains.0.items.0.upper_color', '00B8D9')
            ->assertJsonPath('data.levels.0.domains.0.items.1.upper_color', null)
            ->assertJsonPath('data.levels.0.summary.0.strengths', ['Ali يطلب 1-1', 'نصف قوة'])
            ->assertJsonPath('data.levels.1.summary.0.weaknesses', ['لا يطلب 2-1']);

        // A done level is locked; level 3 later, after resuming
        $this->answer($assessment, [$a2 => 1])->assertStatus(409);
        $this->postJson(self::URL."/{$assessment->id}/resume")->assertOk();
        $this->answer($assessment, [$a2 => 1])->assertStatus(422)->assertJsonPath('reason', 'item_locked');
        $this->answer($assessment, [$c1 => 0, $c2 => 0])->assertOk();
        $this->postJson(self::URL."/{$assessment->id}/finish", ['level_ids' => [$this->levelId(3)]])->assertOk()
            ->assertJsonPath('data.assessment.status', 'completed');

        // The next assessment continues this one: its 1s are carried, its ½ can only stay or be completed
        Carbon::setTestNow('2026-12-20 06:45:00');
        $second = $this->book($consultation, $huda, '2026-12-20 10:00');
        Sanctum::actingAs($huda);
        $this->getJson(self::URL."/{$second->id}")->assertJsonPath('data.start_options.last.id', $assessment->id);
        $this->postJson(self::URL."/{$second->id}/start", ['mode' => 'continue', 'color' => '00B8D9'])->assertStatus(422)->assertJsonPath('reason', 'color_used');
        $form = $this->postJson(self::URL."/{$second->id}/start", ['mode' => 'continue', 'color' => 'FF5630'])->assertOk();
        $form->assertJsonPath('data.levels.0.carried_count', 1)->assertJsonPath('data.levels.0.domains.0.items.0.carried', true)
            ->assertJsonPath('data.levels.0.domains.0.items.1.options', [0, 0.5]);

        $this->answer($second, [$a1 => 0])->assertStatus(422)->assertJsonPath('reason', 'item_locked');
        $this->answer($second, [$a2 => 1])->assertStatus(422)->assertJsonPath('reason', 'bad_score');
        $this->answer($second, [$a2 => 0.5, $b1 => 0.5, $c1 => 1, $c2 => 0])->assertOk();
        $this->postJson(self::URL."/{$second->id}/finish", ['level_ids' => [$this->levelId(1), $this->levelId(3)], 'close' => true])->assertOk()
            ->assertJsonPath('data.assessment.status', 'finished');

        $level1 = $this->getJson(self::URL."/{$second->id}/result")->assertOk()->json('data.levels.0.domains.0.items');
        $this->assertSame(['total' => 1, 'lower_color' => '00B8D9', 'upper_color' => '00B8D9'], array_intersect_key($level1[0], array_flip(['total', 'lower_color', 'upper_color'])));
        $this->assertSame(['total' => 1, 'lower_color' => '00B8D9', 'upper_color' => 'FF5630'], array_intersect_key($level1[1], array_flip(['total', 'lower_color', 'upper_color'])));
    }

    public function test_access_transfer_and_parent_view(): void
    {
        $consultation = $this->consultation();
        $huda = $this->specialist();
        $rami = $this->specialist('Rami');
        $assessment = $this->book($consultation, $huda);
        $parent = $consultation->child->guardian;

        // Own only; a plain employee has no access
        Sanctum::actingAs($rami);
        $this->getJson(self::URL)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(self::URL."/{$assessment->id}")->assertForbidden()->assertJsonPath('reason', 'not_your_assessment');
        $this->postJson(self::URL."/{$assessment->id}/start", ['mode' => 'new', 'color' => '36B37E'])->assertForbidden();
        Sanctum::actingAs(User::factory()->employee()->create());
        $this->getJson(self::URL)->assertForbidden();

        // Early is only a warning (timing), then level 1 only, kept to continue
        Carbon::setTestNow('2026-12-20 05:00:00');
        Sanctum::actingAs($huda);
        $this->getJson(self::URL."/{$assessment->id}")->assertOk()->assertJsonPath('data.can.start', true)->assertJsonPath('data.can.timing', 'early');
        Carbon::setTestNow('2026-12-20 05:40:00');
        $this->getJson(self::URL."/{$assessment->id}")->assertOk()->assertJsonPath('data.can.timing', 'on_time');
        $this->postJson(self::URL."/{$assessment->id}/start", ['mode' => 'new', 'color' => '36B37E'])->assertOk();
        $this->answer($assessment, array_fill_keys($this->items[1], 1))->assertOk();
        $this->postJson(self::URL."/{$assessment->id}/finish", ['level_ids' => [$this->levelId(1)], 'close' => false])->assertOk();

        // The parent sees the done level; another parent sees nothing
        Sanctum::actingAs($parent);
        $this->getJson('/api/me/assessments')->assertOk()->assertJsonPath('data.0.status', 'incomplete')->assertJsonPath('data.0.levels_done.0.number', 1);
        $this->getJson("/api/me/assessments/{$assessment->id}")->assertOk()->assertJsonCount(1, 'data.levels')->assertJsonPath('data.levels.0.score', 2);
        $this->getJson("/api/me/children/{$consultation->child_id}")->assertOk()->assertJsonPath('data.assessments.0.id', $assessment->id);
        Sanctum::actingAs(User::factory()->parent()->create());
        $this->getJson("/api/me/assessments/{$assessment->id}")->assertNotFound();

        // Transferred: Rami continues it, Huda no longer can
        Sanctum::actingAs($this->staff());
        $this->postJson(self::URL."/{$assessment->id}/transfer", ['specialist_id' => $rami->id])->assertOk()->assertJsonPath('data.specialist.id', $rami->id);
        Sanctum::actingAs($huda);
        $this->postJson(self::URL."/{$assessment->id}/resume")->assertForbidden();
        Sanctum::actingAs($rami);
        $this->getJson(self::URL)->assertJsonCount(1, 'data');
        $this->postJson(self::URL."/{$assessment->id}/resume")->assertOk()->assertJsonPath('data.levels.0.done', true);

        // Reminder for one tomorrow
        $other = $this->consultation();
        $this->book($other, $huda, '2026-12-21 08:00');
        $this->artisan('appointments:send-reminders')->assertSuccessful();
        Notification::assertSentTo($other->child->guardian, AssessmentNotification::class, fn ($n, $channels, $notifiable) => $n->toArray($notifiable)['kind'] === 'assessment_reminder');
    }

    public function test_staff_set_the_fee_of_one_assessment_and_the_parent_sees_it(): void
    {
        // Booked before any fee was set: the parent owes nothing yet.
        $assessment = $this->book($this->consultation(), $this->specialist());
        $this->assertNull($assessment->fee);
        $url = self::URL."/{$assessment->id}";

        Sanctum::actingAs($this->staff());
        $this->patchJson("{$url}/fee", ['fee' => 25])->assertForbidden();

        $cashier = User::factory()->employee()->create();
        $cashier->givePermissionTo(['assessments.payment', 'assessments.view_all']);
        Sanctum::actingAs($cashier);
        $this->patchJson("{$url}/fee", [])->assertStatus(422);
        $this->patchJson("{$url}/fee", ['fee' => -1])->assertStatus(422);
        $this->patchJson("{$url}/fee", ['fee' => 25.5])->assertOk()
            ->assertJsonPath('data.assessment.fee', 25.5)->assertJsonPath('data.assessment.paid', false);

        Sanctum::actingAs($assessment->guardian);
        $this->getJson("/api/me/assessments/{$assessment->id}")->assertJsonPath('data.assessment.fee', 25.5)->assertJsonPath('data.assessment.currency', 'JOD');
        $this->getJson('/api/me/finance')->assertJsonPath('data.totals.upcoming', 25.5);

        // Locked once paid.
        Sanctum::actingAs($cashier);
        $this->postJson("{$url}/payment", ['method' => 'cash'])->assertOk();
        $this->patchJson("{$url}/fee", ['fee' => 30])->assertStatus(409)->assertJsonPath('reason', 'already_paid');
    }

    public function test_a_fee_can_be_given_when_booking(): void
    {
        $consultation = $this->consultation();
        Sanctum::actingAs($this->staff());
        $this->postJson(self::URL, [
            'child_id' => $consultation->child_id, 'consultation_id' => $consultation->id,
            'specialist_id' => $this->specialist()->id, 'starts_at' => '2026-12-21 10:00', 'fee' => 60,
        ])->assertCreated()->assertJsonPath('data.fee', 60);
    }
}

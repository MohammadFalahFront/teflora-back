<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentLevel;
use App\Models\Child;
use App\Models\Consultation;
use App\Models\ConsultationRequest;
use App\Models\MilestoneDomain;
use App\Models\MilestoneItem;
use App\Models\MilestoneLevel;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** A child with one finished consultation and one assessment (level 1 done: one item 1, one item ½). */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/reports';

    private Child $child;

    private Consultation $consultation;

    private Assessment $assessment;

    private User $consultant;

    private User $specialist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
        Storage::fake('local');

        $domain = MilestoneDomain::create(['name' => 'الطلب', 'symbol' => 'Mand', 'display_order' => 1]);
        $level = MilestoneLevel::where('number', 1)->firstOrFail();
        $items = collect([1, 2])->map(fn ($n) => MilestoneItem::create([
            'level_id' => $level->id, 'domain_id' => $domain->id, 'display_order' => $n,
            'wording' => [
                'male' => ['title' => "يطلب {{name}} {$n}", 'strength' => "{{name}} يطلب {$n}", 'half_strength' => 'نصف قوة',
                    'half_weakness' => 'نصف ضعف', 'zero_weakness' => 'لا يطلب', 'practice' => 'تدريب {{name}}'],
                'female' => ['title' => '', 'strength' => '', 'half_strength' => '', 'half_weakness' => '', 'zero_weakness' => '', 'practice' => ''],
            ],
        ]));

        $this->consultant = User::factory()->employee()->create(['name' => 'Sami', 'is_consultant' => true]);
        $this->specialist = User::factory()->employee()->create(['name' => 'Huda', 'is_specialist' => true]);
        $parent = User::factory()->parent()->create();
        $this->child = Child::factory()->create(['guardian_id' => $parent->id, 'first_name' => 'Ali', 'gender' => 'male']);
        $request = ConsultationRequest::create([
            'reference' => 'R-1', 'child_id' => $this->child->id, 'guardian_id' => $parent->id, 'main_concern' => 'لا يتكلم', 'status' => 'closed',
        ]);
        $appointment = Appointment::create([
            'reference' => 'A-1', 'consultation_request_id' => $request->id, 'child_id' => $this->child->id, 'guardian_id' => $parent->id,
            'consultant_id' => $this->consultant->id, 'starts_at' => '2026-12-10 06:00:00', 'ends_at' => '2026-12-10 06:30:00',
            'status' => 'completed', 'currency' => 'JOD',
        ]);
        $this->consultation = Consultation::create([
            'appointment_id' => $appointment->id, 'child_id' => $this->child->id, 'consultant_id' => $this->consultant->id,
            'health' => 'سليم', 'home_recommendations' => ['اقرأ معه', ''], 'needs_assessment' => true, 'started_at' => now(), 'finished_at' => now(),
        ]);
        $this->assessment = Assessment::create([
            'reference' => 'M-1', 'child_id' => $this->child->id, 'guardian_id' => $parent->id, 'consultation_id' => $this->consultation->id,
            'specialist_id' => $this->specialist->id, 'starts_at' => '2026-12-12 06:00:00', 'ends_at' => '2026-12-12 07:00:00',
            'status' => 'incomplete', 'mode' => 'new', 'color' => '00B8D9',
        ]);
        AssessmentLevel::create(['assessment_id' => $this->assessment->id, 'level_id' => $level->id, 'done_at' => now(), 'done_by' => $this->specialist->id]);
        AssessmentAnswer::create(['assessment_id' => $this->assessment->id, 'item_id' => $items[0]->id, 'score' => 1, 'total' => 1, 'lower_color' => '00B8D9', 'upper_color' => '00B8D9']);
        AssessmentAnswer::create(['assessment_id' => $this->assessment->id, 'item_id' => $items[1]->id, 'score' => 0.5, 'total' => 0.5, 'lower_color' => '00B8D9']);
    }

    private function staff(array $permissions = ['reports.index', 'reports.show', 'reports.create', 'reports.update', 'reports.delete', 'reports.finalize']): User
    {
        $user = User::factory()->employee()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    /** A real 1x1 PNG (the GD extension may be missing). */
    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function create(): int
    {
        return $this->postJson(self::URL, [
            'child_id' => $this->child->id, 'consultation_ids' => [$this->consultation->id], 'assessment_ids' => [$this->assessment->id],
        ])->assertCreated()->json('data.report.id');
    }

    public function test_pick_create_and_edit(): void
    {
        // Another child with nothing finished is not offered.
        Child::factory()->create(['guardian_id' => $this->child->guardian_id]);
        $this->specialist->forceFill(['signature_path' => $this->png('s.png')->store('signatures', 'local')])->save();
        Sanctum::actingAs($this->staff());

        $this->getJson(self::URL.'/children')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->child->id);
        $this->getJson(self::URL."/children/{$this->child->id}/sources")->assertOk()
            ->assertJsonPath('data.consultations.0.id', $this->consultation->id)
            ->assertJsonPath('data.consultations.0.reference', 'A-1')
            ->assertJsonPath('data.assessments.0.id', $this->assessment->id)
            ->assertJsonPath('data.assessments.0.levels_done.0.number', 1);

        // Nothing picked / not this child's
        $this->postJson(self::URL, ['child_id' => $this->child->id, 'consultation_ids' => [], 'assessment_ids' => []])
            ->assertStatus(422)->assertJsonPath('reason', 'nothing_picked');
        $this->postJson(self::URL, ['child_id' => $this->child->id, 'consultation_ids' => [999], 'assessment_ids' => []])
            ->assertStatus(422)->assertJsonPath('reason', 'bad_items')->assertJsonPath('data.consultation_ids.0', 999);

        $res = $this->postJson(self::URL, [
            'child_id' => $this->child->id, 'consultation_ids' => [$this->consultation->id], 'assessment_ids' => [$this->assessment->id],
        ])->assertCreated();
        $id = $res->json('data.report.id');
        $res->assertJsonPath('data.report.reference', sprintf('RP-%05d', $id))
            ->assertJsonPath('data.report.status', 'draft')
            ->assertJsonPath('data.can.finalize', true)
            ->assertJsonPath('data.data.child.first_name', 'Ali')
            ->assertJsonPath('data.data.consultations.0.consultant.name', 'Sami')
            ->assertJsonPath('data.data.consultations.0.request.main_concern', 'لا يتكلم')
            ->assertJsonPath('data.data.assessments.0.levels.0.score', 1.5)
            ->assertJsonPath('data.data.assessments.0.remaining_levels.0.number', 2)
            ->assertJsonPath('data.content.case_description', 'لا يتكلم')
            ->assertJsonPath("data.content.consultations.{$this->consultation->id}.home_recommendations", ['اقرأ معه'])
            ->assertJsonPath('data.content.team.0.name', 'Sami')
            ->assertJsonPath('data.content.team.1.user_id', $this->specialist->id);
        $levelId = $res->json('data.data.assessments.0.levels.0.id');
        $res->assertJsonPath("data.content.assessments.{$this->assessment->id}.summary.{$levelId}.0.strengths", ['Ali يطلب 1', 'نصف قوة'])
            ->assertJsonPath("data.content.assessments.{$this->assessment->id}.summary.{$levelId}.0.practice", ['تدريب Ali']);
        $people = collect($res->json('data.data.people'))->keyBy('id');
        $this->assertStringStartsWith('data:image/', $people[$this->specialist->id]['signature']);
        $this->assertNull($people[$this->consultant->id]['signature']);

        // Typing: other consultations / assessments are dropped
        $content = $res->json('data.content');
        $content['case_description'] = 'وصف جديد';
        $content['consultations'][$this->consultation->id]['health'] = 'سليم تمامًا';
        $content['consultations'][777] = ['health' => 'x'];
        $content['assessments'][$this->assessment->id]['hidden_levels'] = [$levelId];
        $content['team'][] = ['user_id' => null, 'name' => 'Rana', 'role' => 'مديرة', 'specialty' => ''];
        $this->putJson(self::URL."/{$id}", ['content' => $content])->assertOk()->assertJsonPath('data.report.updated_by.id', auth()->id());
        $saved = Report::findOrFail($id)->content;
        $this->assertSame('وصف جديد', $saved['case_description']);
        $this->assertSame('سليم تمامًا', $saved['consultations'][$this->consultation->id]['health']);
        $this->assertArrayNotHasKey(777, $saved['consultations']);
        $this->assertSame([$levelId], $saved['assessments'][$this->assessment->id]['hidden_levels']);
        $this->assertCount(3, $saved['team']);

        // The list and its filters
        $this->getJson(self::URL.'?status=draft&search=Ali')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.consultations_count', 1)->assertJsonPath('data.0.assessments_count', 1);
        $this->getJson(self::URL.'?status=final')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(self::URL.'?created_by='.auth()->id())->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(self::URL.'/authors')->assertOk()->assertJsonPath('data.0.id', auth()->id());
    }

    public function test_finalize_unlock_and_parent_copy(): void
    {
        $staff = $this->staff();
        Sanctum::actingAs($staff);
        $id = $this->create();
        $content = Report::findOrFail($id)->content;

        $this->postJson(self::URL."/{$id}/finalize")->assertOk()
            ->assertJsonPath('data.report.status', 'final')->assertJsonPath('data.report.sent', true)
            ->assertJsonPath('data.can.update', false)->assertJsonPath('data.can.unlock', true);
        Notification::assertSentTo($this->child->guardian, ReportNotification::class, fn ($n, $channels, $notifiable) => $n->toArray($notifiable)['kind'] === 'report_ready');

        // Locked
        $this->putJson(self::URL."/{$id}", ['content' => $content])->assertStatus(409)->assertJsonPath('reason', 'report_locked');
        $this->postJson(self::URL."/{$id}/finalize")->assertStatus(409);
        $this->deleteJson(self::URL."/{$id}")->assertStatus(409)->assertJsonPath('reason', 'report_locked');

        // The approved copy does not follow later changes to the consultation
        $this->consultation->update(['health' => 'تغيّر']);
        $this->getJson(self::URL."/{$id}")->assertOk()->assertJsonPath('data.data.consultations.0.health', 'سليم');

        // Unlock and edit: the parent keeps the approved copy until it is approved again
        $this->postJson(self::URL."/{$id}/unlock")->assertOk()->assertJsonPath('data.report.status', 'draft')
            ->assertJsonPath('data.data.consultations.0.health', 'تغيّر')->assertJsonPath('data.can.delete', false);
        $content['case_description'] = 'بعد التعديل';
        $this->putJson(self::URL."/{$id}", ['content' => $content])->assertOk();
        $this->deleteJson(self::URL."/{$id}")->assertStatus(409)->assertJsonPath('reason', 'report_already_sent');

        Sanctum::actingAs($this->child->guardian);
        $this->getJson('/api/me/reports')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.reference', sprintf('RP-%05d', $id));
        $this->getJson("/api/me/reports/{$id}")->assertOk()
            ->assertJsonPath('data.content.case_description', 'لا يتكلم')
            ->assertJsonPath('data.data.assessments.0.levels.0.domains.0.items.1.lower_color', '00B8D9');
        $this->getJson("/api/me/children/{$this->child->id}")->assertOk()->assertJsonCount(1, 'data.reports');

        Sanctum::actingAs($staff);
        $this->postJson(self::URL."/{$id}/finalize")->assertOk();
        Notification::assertSentTo($this->child->guardian, ReportNotification::class, fn ($n, $channels, $notifiable) => $n->toArray($notifiable)['kind'] === 'report_updated');
        Sanctum::actingAs($this->child->guardian);
        $this->getJson("/api/me/reports/{$id}")->assertOk()->assertJsonPath('data.content.case_description', 'بعد التعديل');
    }

    public function test_access_delete_and_signatures(): void
    {
        $staff = $this->staff();
        Sanctum::actingAs($staff);
        $id = $this->create();

        // A draft is not the parent's, and another parent never sees it
        Sanctum::actingAs($this->child->guardian);
        $this->getJson('/api/me/reports')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/me/reports/{$id}")->assertNotFound();
        $this->getJson("/api/me/children/{$this->child->id}")->assertOk()->assertJsonCount(0, 'data.reports');

        // Permissions
        Sanctum::actingAs($this->staff(['reports.index', 'reports.show']));
        $this->getJson(self::URL."/{$id}")->assertOk()->assertJsonPath('data.can.update', false)->assertJsonPath('data.can.finalize', false);
        $this->putJson(self::URL."/{$id}", ['content' => ['case_description' => 'x']])->assertForbidden();
        $this->postJson(self::URL."/{$id}/finalize")->assertForbidden();
        $this->getJson(self::URL.'/children')->assertForbidden();

        // The staff child page lists drafts
        $viewer = $this->staff(['children.show']);
        Sanctum::actingAs($viewer);
        $this->getJson("/api/admin/children/{$this->child->id}")->assertOk()->assertJsonCount(1, 'data.reports')->assertJsonPath('data.reports.0.status', 'draft');

        // Never sent: may be deleted
        Sanctum::actingAs($staff);
        $this->deleteJson(self::URL."/{$id}")->assertOk();
        $this->assertDatabaseMissing('reports', ['id' => $id]);

        // Own signature
        Sanctum::actingAs($this->specialist);
        $this->getJson('/api/admin/signature')->assertOk()->assertJsonPath('data.signature', null);
        $this->postJson('/api/admin/signature', ['signature' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf')])->assertStatus(422);
        $url = $this->postJson('/api/admin/signature', ['signature' => $this->png('sign.png')])->assertOk()->json('data.signature');
        $this->assertStringStartsWith('data:image/png;base64,', $url);
        $old = $this->specialist->refresh()->signature_path;
        $this->postJson('/api/admin/signature', ['signature' => $this->png('sign2.png')])->assertOk();
        Storage::disk('local')->assertMissing($old);

        // Only its owner can change it: not even a user manager
        $admin = $this->staff(['users.show', 'users.update']);
        Sanctum::actingAs($admin);
        $this->getJson("/api/admin/users/{$this->specialist->id}")->assertOk()->assertJsonPath('data.has_signature', true);
        $this->deleteJson("/api/admin/users/{$this->specialist->id}/signature")->assertNotFound();
        $this->postJson("/api/admin/users/{$this->specialist->id}/signature", ['signature' => $this->png('x.png')])->assertNotFound();
        $this->assertNotNull($this->specialist->refresh()->signature_path);
        Sanctum::actingAs($this->child->guardian);
        $this->getJson('/api/admin/signature')->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Assessment;
use App\Models\Child;
use App\Models\ConsultationRequest;
use App\Models\User;
use App\Models\VisitorRequest;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Today (local, Asia/Amman): two consultations for Sami, one for Rana, one assessment for Huda. */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/dashboard';

    private User $sami;

    private User $huda;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Asia/Amman'));

        $this->sami = User::factory()->employee()->create(['name' => 'Sami', 'is_consultant' => true]);
        $rana = User::factory()->employee()->create(['name' => 'Rana', 'is_consultant' => true]);
        $this->huda = User::factory()->employee()->create(['name' => 'Huda', 'is_specialist' => true]);
        $parent = User::factory()->parent()->create();
        $ali = Child::factory()->create(['guardian_id' => $parent->id, 'first_name' => 'Ali', 'gender' => 'male', 'date_of_birth' => '2022-01-01']);
        Child::factory()->create(['guardian_id' => $parent->id, 'first_name' => 'Sara', 'gender' => 'female', 'date_of_birth' => '2016-01-01']);
        $request = ConsultationRequest::create(['reference' => 'R-1', 'child_id' => $ali->id, 'guardian_id' => $parent->id, 'main_concern' => 'x', 'status' => 'pending']);

        $book = fn (User $who, string $local, string $status, ?float $fee = null) => Appointment::create([
            'reference' => 'A-'.uniqid(), 'consultation_request_id' => $request->id, 'child_id' => $ali->id, 'guardian_id' => $parent->id,
            'consultant_id' => $who->id, 'starts_at' => CarbonImmutable::parse($local, 'Asia/Amman')->utc(),
            'ends_at' => CarbonImmutable::parse($local, 'Asia/Amman')->addMinutes(30)->utc(), 'status' => $status, 'currency' => 'JOD', 'fee' => $fee,
        ]);
        $book($this->sami, '2026-12-20 07:45', 'in_progress');   // running now
        $book($this->sami, '2026-12-20 11:00', 'scheduled');     // later today
        $book($rana, '2026-12-20 12:00', 'scheduled');
        $book($this->sami, '2026-12-18 10:00', 'completed', 15); // done, unpaid
        $book($this->sami, '2026-12-17 10:00', 'missed');

        Assessment::create([
            'reference' => 'M-1', 'child_id' => $ali->id, 'guardian_id' => $parent->id, 'specialist_id' => $this->huda->id,
            'starts_at' => CarbonImmutable::parse('2026-12-20 13:00', 'Asia/Amman')->utc(), 'ends_at' => CarbonImmutable::parse('2026-12-20 14:00', 'Asia/Amman')->utc(),
            'status' => 'scheduled',
        ]);
        VisitorRequest::create(['reference' => 'V-1', 'visitor_name' => 'Visitor', 'phone' => '0790000000', 'child_name' => 'Kid', 'child_date_of_birth' => '2022-05-01', 'child_gender' => 'male']);
    }

    public function test_an_admin_sees_every_part(): void
    {
        $admin = User::factory()->employee()->create();
        $admin->givePermissionTo(['consultations.view_all', 'assessments.view_all', 'assessments.create', 'children.index', 'guardians.index',
            'reports.index', 'consultation_requests.index', 'visitor_requests.index', 'appointments.payment']);
        Sanctum::actingAs($admin);

        $data = $this->getJson(self::URL)->assertOk()->json('data');

        $this->assertSame('all', $data['consultations']['scope']);
        $this->assertSame(3, $data['consultations']['today']['total']);
        $this->assertCount(1, $data['consultations']['today']['now']);
        $this->assertSame('07:45', $data['consultations']['today']['now'][0]['time']);
        $this->assertSame(['11:00', '12:00'], array_column($data['consultations']['today']['next'], 'time'));
        $this->assertSame(1, $data['consultations']['unpaid']);
        $this->assertSame(2, $data['consultations']['upcoming']);
        $this->assertCount(14, $data['consultations']['days']);
        $days = collect($data['consultations']['days'])->keyBy('date');
        $this->assertSame(1, $days['2026-12-18']['done']);
        $this->assertSame(1, $days['2026-12-17']['missed']);
        $this->assertSame('Sami', $data['consultations']['consultants'][0]['name']);

        $this->assertSame('13:00', $data['assessments']['today'][0]['time']);
        $this->assertSame(1, $data['assessments']['open']['scheduled']);
        $this->assertSame(2, $data['children']['total']);
        $this->assertSame(['male' => 1, 'female' => 1], $data['children']['by_gender']);
        $this->assertSame(1, $data['children']['ages']['3_5']);
        $this->assertSame(1, $data['children']['ages']['9_plus']);
        $this->assertCount(6, $data['children']['months']);
        $this->assertSame(1, $data['guardians']['total']);
        $this->assertSame(['draft' => 0, 'final' => 0, 'month' => 0], $data['reports']);

        $attention = collect($data['attention'])->pluck('count', 'key');
        $this->assertSame(1, $attention['consultation_requests']);
        $this->assertSame(1, $attention['visitor_requests']);
        $this->assertSame(1, $attention['unpaid']);
        $this->assertFalse($attention->has('appointment_requests'));
    }

    public function test_a_consultant_sees_only_their_own(): void
    {
        Sanctum::actingAs($this->sami);

        $data = $this->getJson(self::URL)->assertOk()->json('data');

        $this->assertSame('own', $data['consultations']['scope']);
        $this->assertSame(2, $data['consultations']['today']['total']);
        $this->assertNull($data['consultations']['unpaid']);
        $this->assertSame([], $data['consultations']['consultants']);
        $this->assertNull($data['assessments']);
        $this->assertNull($data['children']);
        $this->assertNull($data['guardians']);
        $this->assertNull($data['reports']);
        // Their consultation still open after its time is waiting for them.
        $this->travelTo(CarbonImmutable::parse('2026-12-20 09:00:00', 'Asia/Amman'));
        $attention = collect($this->getJson(self::URL)->json('data.attention'))->pluck('count', 'key');
        $this->assertSame(['my_unfinished' => 1], $attention->all());
    }

    public function test_a_specialist_and_an_employee_without_permissions(): void
    {
        Sanctum::actingAs($this->huda);
        $data = $this->getJson(self::URL)->assertOk()->json('data');
        $this->assertNull($data['consultations']);
        $this->assertSame('own', $data['assessments']['scope']);
        $this->assertCount(1, $data['assessments']['today']);
        $this->assertNull($data['assessments']['waiting']);

        Sanctum::actingAs(User::factory()->employee()->create());
        $data = $this->getJson(self::URL)->assertOk()->json('data');
        $this->assertNull($data['consultations']);
        $this->assertNull($data['assessments']);
        $this->assertSame([], $data['attention']);

        Sanctum::actingAs(User::factory()->parent()->create());
        $this->getJson(self::URL)->assertForbidden();
    }
}

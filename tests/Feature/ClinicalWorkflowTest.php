<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClinicalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->withHeader('Accept-Language', 'en');
    }

    private function actor(?array $permissions = null): User
    {
        $user = User::factory()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    private function employee(string $number): Employee
    {
        $user = User::factory()->employee()->create();

        return Employee::create([
            'user_id' => $user->id,
            'employee_no' => $number,
            'full_name' => ['ar' => 'أخصائي', 'en' => 'Specialist'],
            'is_therapist' => true,
            'is_consultant' => true,
            'work_types' => ['consultation', 'assessment'],
            'status' => 'active',
        ]);
    }

    private function child(): Child
    {
        return Child::create([
            'file_no' => 'CH-CLINICAL-01',
            'first_name' => ['ar' => 'آدم', 'en' => 'Adam'],
            'last_name' => ['ar' => 'علي', 'en' => 'Ali'],
            'date_of_birth' => '2021-01-01',
            'gender' => 'male',
        ]);
    }

    public function test_assessment_results_are_scored_approved_published_and_used_to_generate_plan_goals(): void
    {
        $this->actor();
        $employee = $this->employee('EMP-CLINICAL-01');
        $child = $this->child();

        $tool = $this->postJson('/api/admin/clinical/assessment_tools', [
            'code' => 'DEMO',
            'name' => ['ar' => 'أداة تجريبية', 'en' => 'Demo tool'],
            'default_duration_minutes' => 45,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Demo tool')
            ->json('data');

        $ageGroup = $this->postJson('/api/admin/clinical/assessment_age_groups', [
            'assessment_tool_id' => $tool['id'],
            'code' => 'ALL',
            'name' => ['ar' => 'كل الأعمار', 'en' => 'All ages'],
            'from_months' => 0,
            'to_months' => 240,
        ])->assertCreated()->json('data');

        $domain = $this->postJson('/api/admin/clinical/assessment_domains', [
            'assessment_tool_id' => $tool['id'],
            'code' => 'COMM',
            'name' => ['ar' => 'التواصل', 'en' => 'Communication'],
        ])->assertCreated()->json('data');

        $item = $this->postJson('/api/admin/clinical/assessment_items', [
            'assessment_tool_id' => $tool['id'],
            'assessment_domain_id' => $domain['id'],
            'assessment_age_group_id' => $ageGroup['id'],
            'code' => 'COMM-1',
            'title' => ['ar' => 'طلب شيء', 'en' => 'Request an item'],
            'max_score' => 2,
        ])->assertCreated()->json('data');

        $scoreOption = $this->postJson('/api/admin/clinical/assessment_score_options', [
            'assessment_tool_id' => $tool['id'],
            'symbol' => '1',
            'label' => ['ar' => 'يؤدي المهارة', 'en' => 'Demonstrates skill'],
            'value' => 1,
            'outcome' => 'emerging',
        ])->assertCreated()->json('data');

        $assessment = $this->postJson('/api/admin/clinical/assessments', [
            'child_id' => $child->id,
            'assessment_tool_id' => $tool['id'],
            'assessment_age_group_id' => $ageGroup['id'],
            'assessor_id' => $employee->id,
            'assessment_date' => '2030-04-15',
            'chronological_age_months' => 111,
        ])->assertCreated()->assertJsonPath('data.status', 'draft')->json('data');

        $this->putJson('/api/admin/clinical/assessments/'.$assessment['id'].'/results', [
            'results' => [[
                'assessment_item_id' => $item['id'],
                'assessment_score_option_id' => $scoreOption['id'],
                'include_in_plan' => true,
            ]],
        ])->assertOk()->assertJsonPath('data.status', 'in_progress');

        $this->postJson('/api/admin/clinical/assessments/'.$assessment['id'].'/submit')
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_approval')
            ->assertJsonPath('data.total_score', '1.00')
            ->assertJsonPath('data.max_score', '2.00')
            ->assertJsonPath('data.percentage', '50.00');

        $this->postJson('/api/admin/clinical/assessments/'.$assessment['id'].'/approve')
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
        $this->postJson('/api/admin/clinical/assessments/'.$assessment['id'].'/publish')
            ->assertOk()
            ->assertJsonPath('data.status', 'sent_to_parent');

        $plan = $this->postJson('/api/admin/clinical/iep_plans', [
            'child_id' => $child->id,
            'assessment_id' => $assessment['id'],
            'created_by' => $employee->id,
            'title' => 'Initial plan',
            'start_date' => '2030-05-01',
            'end_date' => '2030-10-31',
        ])->assertCreated()->json('data');

        $this->postJson('/api/admin/clinical/iep_plans/'.$plan['id'].'/generate-goals')
            ->assertCreated()
            ->assertJsonPath('data.goals.0.goal', 'Request an item')
            ->assertJsonPath('data.goals.0.assessment_item_id', $item['id']);
    }

    public function test_clinical_endpoints_enforce_per_resource_permissions_and_tool_consistency(): void
    {
        $this->actor();
        $tool = $this->postJson('/api/admin/clinical/assessment_tools', [
            'code' => 'TOOL-A',
            'name' => ['ar' => 'الأداة أ', 'en' => 'Tool A'],
            'default_duration_minutes' => 30,
        ])->assertCreated()->json('data');
        $otherTool = $this->postJson('/api/admin/clinical/assessment_tools', [
            'code' => 'TOOL-B',
            'name' => ['ar' => 'الأداة ب', 'en' => 'Tool B'],
            'default_duration_minutes' => 30,
        ])->assertCreated()->json('data');
        $domain = $this->postJson('/api/admin/clinical/assessment_domains', [
            'assessment_tool_id' => $otherTool['id'],
            'code' => 'OTHER',
            'name' => ['ar' => 'مجال', 'en' => 'Domain'],
        ])->assertCreated()->json('data');

        $this->postJson('/api/admin/clinical/assessment_goals', [
            'assessment_tool_id' => $tool['id'],
            'assessment_domain_id' => $domain['id'],
            'title' => ['ar' => 'هدف', 'en' => 'Goal'],
        ])->assertUnprocessable();

        $limitedUser = User::factory()->create();
        $limitedUser->givePermissionTo('assessment_tools.index');
        Sanctum::actingAs($limitedUser);
        $this->getJson('/api/admin/clinical/assessment_tools')->assertOk();
        $this->postJson('/api/admin/clinical/assessment_tools', [
            'code' => 'DENIED',
            'name' => ['ar' => 'ممنوع', 'en' => 'Denied'],
            'default_duration_minutes' => 30,
        ])->assertForbidden();
    }

    public function test_recommendations_reports_and_plans_follow_their_approval_states(): void
    {
        $this->actor();
        $employee = $this->employee('EMP-CLINICAL-02');
        $child = $this->child();

        $recommendation = $this->postJson('/api/admin/clinical/recommendations', [
            'child_id' => $child->id,
            'author_id' => $employee->id,
            'category' => 'service',
            'title' => 'Communication support',
            'body' => 'Coordinate with the family.',
        ])->assertCreated()->json('data');
        $this->postJson('/api/admin/clinical/recommendations/'.$recommendation['id'].'/submit')->assertOk()
            ->assertJsonPath('data.status', 'pending_approval');
        $this->postJson('/api/admin/clinical/recommendations/'.$recommendation['id'].'/approve')->assertOk()
            ->assertJsonPath('data.status', 'approved');
        $this->postJson('/api/admin/clinical/recommendations/'.$recommendation['id'].'/publish')->assertOk()
            ->assertJsonPath('data.visible_to_parent', true);

        $report = $this->postJson('/api/admin/clinical/reports', [
            'child_id' => $child->id,
            'author_id' => $employee->id,
            'type' => 'summary',
            'title' => 'Initial summary',
            'content' => ['sections' => []],
        ])->assertCreated()->json('data');
        $this->postJson('/api/admin/clinical/reports/'.$report['id'].'/submit')->assertOk();
        $this->postJson('/api/admin/clinical/reports/'.$report['id'].'/approve')->assertOk();
        $this->postJson('/api/admin/clinical/reports/'.$report['id'].'/publish')->assertOk()
            ->assertJsonPath('data.status', 'published');

        $plan = $this->postJson('/api/admin/clinical/iep_plans', [
            'child_id' => $child->id,
            'created_by' => $employee->id,
            'title' => 'Initial plan',
            'start_date' => '2030-05-01',
            'end_date' => '2030-10-31',
        ])->assertCreated()->json('data');
        $this->postJson('/api/admin/clinical/iep_goals', [
            'iep_plan_id' => $plan['id'],
            'goal' => 'Request a preferred activity.',
            'target_percentage' => 80,
        ])->assertCreated();
        $this->postJson('/api/admin/clinical/iep_plans/'.$plan['id'].'/submit')->assertOk();
        $this->postJson('/api/admin/clinical/iep_plans/'.$plan['id'].'/approve')->assertOk();
        $this->postJson('/api/admin/clinical/iep_plans/'.$plan['id'].'/publish')->assertOk()
            ->assertJsonPath('data.status', 'sent_to_parent');
    }
}

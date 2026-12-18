<?php

namespace Tests\Feature;

use App\Models\MilestoneDomain;
use App\Models\MilestoneItem;
use App\Models\MilestoneLevel;
use App\Models\Role;
use App\Models\User;
use App\Services\MilestoneImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MilestoneBankTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/milestone';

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

    private function texts(string $title): array
    {
        return ['title' => $title, 'strength' => '', 'half_strength' => '', 'half_weakness' => '', 'zero_weakness' => '', 'practice' => ''];
    }

    public function test_three_levels_exist(): void
    {
        $this->actor();
        $this->getJson(self::URL.'/levels')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.number', 1)
            ->assertJsonPath('data.2.age_to_months', 48);
    }

    public function test_domain_crud_and_delete_blocked_when_used(): void
    {
        $this->actor();
        $id = $this->postJson(self::URL.'/domains', ['name' => 'الطلب', 'symbol' => 'Mand', 'chart_title' => 'طلب'])
            ->assertCreated()->json('data.id');
        $this->postJson(self::URL.'/domains', ['name' => 'x', 'symbol' => 'Mand'])->assertStatus(422);
        $this->patchJson(self::URL."/domains/{$id}", ['display_order' => 2])->assertOk()->assertJsonPath('data.display_order', 2);

        MilestoneItem::create(['level_id' => MilestoneLevel::first()->id, 'domain_id' => $id, 'wording' => ['male' => $this->texts('a'), 'female' => $this->texts('b')]]);
        $this->deleteJson(self::URL."/domains/{$id}")->assertStatus(409)->assertJsonPath('reason', 'domain_in_use');
    }

    public function test_item_create_orders_and_keeps_untouched_texts(): void
    {
        $this->actor();
        $level = MilestoneLevel::where('number', 1)->first();
        $domain = MilestoneDomain::create(['name' => 'الطلب', 'symbol' => 'Mand']);

        $payload = ['level_id' => $level->id, 'domain_id' => $domain->id, 'wording' => [
            'male' => [...$this->texts('يطلب {{name}} شيئين'), 'practice' => 'تدريب'],
            'female' => $this->texts('تطلب {{name}} شيئين'),
        ]];
        $first = $this->postJson(self::URL.'/items', $payload)->assertCreated()
            ->assertJsonPath('data.display_order', 1)
            ->assertJsonPath('data.domain.symbol', 'Mand')
            ->json('data.id');
        $this->postJson(self::URL.'/items', $payload)->assertCreated()->assertJsonPath('data.display_order', 2);

        // Only the girl's title changes; the boy's practice text stays.
        $this->patchJson(self::URL."/items/{$first}", ['wording' => ['female' => ['title' => 'تطلب {{name}} ثلاثة أشياء']]])
            ->assertOk()
            ->assertJsonPath('data.wording.female.title', 'تطلب {{name}} ثلاثة أشياء')
            ->assertJsonPath('data.wording.male.practice', 'تدريب');

        $this->getJson(self::URL."/items?level_id={$level->id}")->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_item_validation(): void
    {
        $this->actor();
        $res = $this->postJson(self::URL.'/items', ['level_id' => 99, 'wording' => ['male' => ['title' => '']]])->assertStatus(422);
        foreach (['level_id', 'domain_id', 'wording.male.title', 'wording.female'] as $field) {
            $this->assertArrayHasKey($field, $res->json('errors'));
        }
    }

    public function test_bank_needs_permission(): void
    {
        $this->actor(['users.index']);
        $this->getJson(self::URL.'/levels')->assertForbidden();
    }

    public function test_import_from_sawa_export(): void
    {
        $male = ['title' => 'يطلب {{name}}', 'half_strength' => 'نصف قوة', 'half_weakness' => 'نصف ضعف', 'half_plan_goal' => 'خطة', 'zero_weakness' => 'ضعف', 'zero_plan_goal' => 'خطة', 'practice' => 'تمرين'];
        $data = [
            'levels' => [['id' => 7, 'title' => 'المستوى الأول (0–18 شهراً)', 'age' => 1], ['id' => 8, 'title' => 'المستوى الثاني', 'age' => 2]],
            'domains' => [['id' => 1, 'title' => 'الطلب', 'sympol' => 'Mand', 'chart_title' => 'طلب', 'form' => null], ['id' => 10, 'title' => 'EESA', 'sympol' => 'EESA', 'form' => 'eesa']],
            'subtests' => [['id' => 3, 'level_id' => 7], ['id' => 4, 'level_id' => 8]],
            'questions' => [
                ['id' => 100, 'subtest_id' => 3, 'question_type_id' => 1, 'title' => 'Mand 1', 'display_order' => 1, 'wording' => json_encode(['male' => $male, 'female' => [...$male, 'title' => 'تطلب {{name}}']])],
                ['id' => 101, 'subtest_id' => 4, 'question_type_id' => 1, 'title' => 'Mand 6', 'display_order' => 1, 'wording' => null, 'strength_title' => 'قوة', 'weakness_title' => 'ضعف'],
                ['id' => 102, 'subtest_id' => 3, 'question_type_id' => 10, 'title' => 'EESA 1', 'display_order' => 1, 'wording' => null],
            ],
        ];

        $report = app(MilestoneImportService::class)->import($data);
        $this->assertSame(['levels' => 2, 'domains' => 1, 'items_created' => 2, 'items_updated' => 0, 'skipped' => 1], $report);

        $item = MilestoneItem::where('source_id', 100)->first();
        $this->assertSame('تطلب {{name}}', $item->wording['female']['title']);
        $this->assertSame('يطلب {{name}}', $item->wording['male']['strength']); // full score falls back to the title
        $this->assertArrayNotHasKey('half_plan_goal', $item->wording['male']);
        $this->assertSame('المستوى الأول (0–18 شهراً)', MilestoneLevel::where('number', 1)->value('name'));
        $this->assertSame('Mand 6', MilestoneItem::where('source_id', 101)->first()->wording['male']['title']);

        // Running it again updates instead of duplicating.
        $again = app(MilestoneImportService::class)->import($data);
        $this->assertSame(2, $again['items_updated']);
        $this->assertSame(2, MilestoneItem::count());
    }
}

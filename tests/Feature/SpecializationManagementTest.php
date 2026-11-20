<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The reference module, and with it the response contract every endpoint keeps.
 */
class SpecializationManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/specializations';

    protected function setUp(): void
    {
        parent::setUp();
        // Like the Vue app (axios interceptor): always send the UI language.
        $this->withHeader('Accept-Language', 'ar');
    }

    /** Signed in as a staff member holding $permissions (all of them by default). */
    private function actor(?array $permissions = null): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->employee()->create();
        $permissions === null
            ? $user->assignRole(Role::SUPER_ADMIN)
            : $user->givePermissionTo($permissions);

        Sanctum::actingAs($user);

        return $user;
    }

    /** Every response has exactly these six keys, success or failure. */
    private function assertShape(TestResponse $res, bool $success, ?string $reason = null): TestResponse
    {
        $this->assertSame(['success', 'message', 'data', 'meta', 'errors', 'reason'], array_keys($res->json()));

        return $res->assertJsonPath('success', $success)->assertJsonPath('reason', $reason);
    }

    public function test_seeder_registers_the_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);

        foreach (['index', 'show', 'create', 'update', 'delete'] as $action) {
            $this->assertDatabaseHas('permissions', ['name' => "specializations.{$action}", 'group' => 'specializations']);
        }
    }

    public function test_paginated_list(): void
    {
        $this->actor();
        Specialization::factory()->count(3)->create();

        $this->assertShape($this->getJson(self::URL.'?per_page=2'), true)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('errors', null);
    }

    public function test_search_filter_and_fixed_order(): void
    {
        $this->actor();
        Specialization::factory()->create(['code' => 'SPEECH', 'name' => ['ar' => 'النطق واللغة', 'en' => 'Speech']]);
        Specialization::factory()->create(['code' => 'ABA', 'name' => ['ar' => 'تحليل السلوك', 'en' => 'ABA'], 'is_active' => false]);

        $this->getJson(self::URL.'?search='.urlencode('النطق'))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.code', 'SPEECH');
        $this->getJson(self::URL.'?is_active=0')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.code', 'ABA');
        // fixed order: by code, ascending
        $this->getJson(self::URL)->assertJsonPath('data.0.code', 'ABA')->assertJsonPath('data.1.code', 'SPEECH');
    }

    public function test_list_parameters_are_validated(): void
    {
        $this->actor();

        $res = $this->assertShape($this->getJson(self::URL.'?page=0&per_page=500'), false, 'validation_failed')->assertStatus(422);
        $this->assertEqualsCanonicalizing(['page', 'per_page'], array_keys($res->json('errors')));
    }

    public function test_defaults_are_english_and_ten_per_page(): void
    {
        $this->actor();
        Specialization::factory()->count(11)->create();

        // no Accept-Language header at all
        $this->withHeaders(['Accept-Language' => ''])->getJson(self::URL)
            ->assertJsonPath('message', 'Done successfully')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonCount(10, 'data');
    }

    public function test_options_is_a_plain_list(): void
    {
        $this->actor([]); // no permission needed: dropdowns elsewhere use it
        Specialization::factory()->count(2)->create();
        Specialization::factory()->create(['is_active' => false]);

        $this->assertShape($this->getJson(self::URL.'/options'), true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta', null);
    }

    public function test_show_follows_the_request_language(): void
    {
        $this->actor();
        $s = Specialization::factory()->create(['name' => ['ar' => 'النطق', 'en' => 'Speech']]);

        $this->assertShape($this->getJson(self::URL."/{$s->id}"), true)
            ->assertJsonPath('message', 'تمت العملية بنجاح')
            ->assertJsonPath('data.name', 'النطق')
            ->assertJsonPath('data.name_translations.en', 'Speech');

        $this->getJson(self::URL."/{$s->id}", ['Accept-Language' => 'en'])
            ->assertJsonPath('message', 'Done successfully')
            ->assertJsonPath('data.name', 'Speech');
    }

    public function test_create_returns_201_and_runs_the_service(): void
    {
        $this->actor();

        $this->assertShape($this->postJson(self::URL, ['code' => 'ot', 'name' => ['ar' => 'العلاج الوظيفي', 'en' => 'OT']]), true)
            ->assertCreated()
            ->assertJsonPath('message', 'تمت الإضافة بنجاح')
            ->assertJsonPath('data.code', 'OT'); // uppercased by the service
    }

    public function test_update_and_delete(): void
    {
        $this->actor();
        $s = Specialization::factory()->create();

        $this->assertShape($this->patchJson(self::URL."/{$s->id}", ['color' => '#112233']), true)
            ->assertJsonPath('data.color', '#112233');

        $this->assertShape($this->deleteJson(self::URL."/{$s->id}"), true)->assertJsonPath('data', null);
        $this->assertDatabaseMissing('specializations', ['id' => $s->id]);
    }

    public function test_validation_error(): void
    {
        $this->actor();

        $res = $this->assertShape($this->postJson(self::URL, ['name' => ['en' => 'x']]), false, 'validation_failed')
            ->assertStatus(422)
            ->assertJsonPath('data', null);

        $this->assertArrayHasKey('code', $res->json('errors'));
        $this->assertArrayHasKey('name.ar', $res->json('errors'));
    }

    public function test_each_route_checks_its_own_permission(): void
    {
        $this->actor(['specializations.index']);
        $s = Specialization::factory()->create();

        $this->getJson(self::URL)->assertOk();
        $this->assertShape($this->getJson(self::URL."/{$s->id}"), false, 'forbidden')->assertForbidden();
        $this->assertShape($this->deleteJson(self::URL."/{$s->id}"), false, 'forbidden')->assertForbidden();
    }

    public function test_not_found(): void
    {
        $this->actor();

        $this->assertShape($this->getJson(self::URL.'/999'), false, 'not_found')->assertNotFound();
        $this->assertShape($this->getJson('/api/admin/nothing-here'), false, 'not_found')->assertNotFound();
    }

    public function test_unauthenticated(): void
    {
        $this->assertShape($this->getJson(self::URL), false, 'unauthenticated')->assertUnauthorized();
    }

    public function test_parents_cannot_enter_the_admin_area(): void
    {
        Sanctum::actingAs(User::factory()->parent()->create());

        $this->assertShape($this->getJson(self::URL), false, 'forbidden')->assertForbidden();
    }

    public function test_method_not_allowed(): void
    {
        $this->actor();

        $this->assertShape($this->putJson(self::URL), false, 'method_not_allowed')->assertStatus(405);
    }

    public function test_server_error_hides_details_in_production(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/_boom', fn () => throw new \RuntimeException('secret internals'));

        $res = $this->assertShape($this->getJson('/api/_boom'), false, 'server_error')->assertStatus(500);
        $this->assertStringNotContainsString('secret', $res->getContent());
    }
}

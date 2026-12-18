<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkingHoursTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/working-hours';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->employee()->create();
        $user->assignRole(Role::SUPER_ADMIN);
        Sanctum::actingAs($user);

        return $user;
    }

    private function consultant(string $name = 'Dr Sara'): User
    {
        return User::factory()->employee()->create(['name' => $name, 'is_consultant' => true]);
    }

    public function test_lists_only_consultants(): void
    {
        $this->admin();
        $this->consultant('Dr Sara');
        User::factory()->employee()->create(['name' => 'Reception']);

        $names = collect($this->getJson(self::URL)->assertOk()->json('data'))->pluck('name');
        $this->assertContains('Dr Sara', $names);
        $this->assertNotContains('Reception', $names);
        $this->getJson(self::URL.'?search=Sara')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_set_week_replaces_hours(): void
    {
        $this->admin();
        $c = $this->consultant();

        $this->putJson(self::URL."/{$c->id}", ['hours' => [
            ['weekday' => 0, 'start_time' => '09:00', 'end_time' => '12:00'],
            ['weekday' => 0, 'start_time' => '14:00', 'end_time' => '16:30'],
            ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '11:00'],
        ]])->assertOk()
            ->assertJsonCount(3, 'data.hours')
            ->assertJsonPath('data.hours.1.start_time', '14:00')
            ->assertJsonPath('data.weekly_minutes', 390);

        $this->putJson(self::URL."/{$c->id}", ['hours' => []])->assertOk()->assertJsonCount(0, 'data.hours');
    }

    public function test_week_validation_and_overlap(): void
    {
        $this->admin();
        $c = $this->consultant();

        $res = $this->putJson(self::URL."/{$c->id}", ['hours' => [['weekday' => 9, 'start_time' => '09:15', 'end_time' => '08:00']]])->assertStatus(422);
        foreach (['hours.0.weekday', 'hours.0.start_time', 'hours.0.end_time'] as $field) {
            $this->assertArrayHasKey($field, $res->json('errors'));
        }

        $this->putJson(self::URL."/{$c->id}", ['hours' => [
            ['weekday' => 1, 'start_time' => '09:00', 'end_time' => '12:00'],
            ['weekday' => 1, 'start_time' => '11:30', 'end_time' => '13:00'],
        ]])->assertStatus(422)->assertJsonPath('reason', 'hours_overlap');
    }

    public function test_non_consultant_is_refused(): void
    {
        $this->admin();
        $employee = User::factory()->employee()->create();
        $this->putJson(self::URL."/{$employee->id}", ['hours' => []])->assertStatus(422)->assertJsonPath('reason', 'not_consultant');
    }

    public function test_days_off(): void
    {
        $this->admin();
        $c = $this->consultant();
        $date = now()->addDays(3)->toDateString();

        $this->postJson(self::URL."/{$c->id}/days-off", ['date' => $date, 'reason' => 'إجازة'])
            ->assertCreated()->assertJsonPath('data.days_off.0.date', $date);
        $this->postJson(self::URL."/{$c->id}/days-off", ['date' => $date])->assertStatus(409);
        $this->postJson(self::URL."/{$c->id}/days-off", ['date' => now()->subDay()->toDateString()])->assertStatus(422);

        $id = $c->daysOff()->first()->id;
        $other = $this->consultant('Other');
        $this->deleteJson(self::URL."/{$other->id}/days-off/{$id}")->assertNotFound();
        $this->deleteJson(self::URL."/{$c->id}/days-off/{$id}")->assertOk();
        $this->assertSame(0, $c->daysOff()->count());
    }

    public function test_consultant_switch_on_users_page(): void
    {
        $this->admin();
        $employee = User::factory()->employee()->create(['name' => 'New Doctor']);

        $this->getJson(self::URL.'?search=Doctor')->assertJsonPath('meta.total', 0);
        $this->patchJson("/api/admin/users/{$employee->id}", ['is_consultant' => true])
            ->assertOk()->assertJsonPath('data.is_consultant', true);
        $this->getJson(self::URL.'?search=Doctor')->assertJsonPath('meta.total', 1);

        $parent = User::factory()->parent()->create();
        $this->patchJson("/api/admin/users/{$parent->id}", ['is_consultant' => true])->assertStatus(422);
    }
}

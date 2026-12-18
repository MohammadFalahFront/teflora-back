<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentAuthTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Sara Ahmad',
            'email' => 'sara@teflora.test',
            'phone' => '0501234567',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            ...$overrides,
        ];
    }

    public function test_register_creates_parent_with_guardian_and_signs_in(): void
    {
        $res = $this->postJson('/api/auth/parent/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.type', 'parent')
            ->assertJsonPath('data.user.status', 'active')
            ->assertJsonPath('data.user.permissions', [])
            ->assertJsonMissingPath('data.user.password');

        $user = User::where('email', 'sara@teflora.test')->firstOrFail();
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('Sara Ahmad', $user->name);

        $this->withToken($res->json('data.token'))->getJson('/api/auth/me')->assertOk();
        $this->withToken($res->json('data.token'))->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_register_ignores_privileged_fields(): void
    {
        $this->postJson('/api/auth/parent/register', $this->payload([
            'type' => 'employee', 'status' => 'suspended', 'roles' => [1], 'notes' => 'x',
        ]))->assertCreated();

        $user = User::firstOrFail();
        $this->assertSame(UserType::Parent, $user->type);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertCount(0, $user->roles);
    }

    public function test_register_phone_is_optional(): void
    {
        $this->postJson('/api/auth/parent/register', $this->payload(['phone' => null]))->assertCreated();

        $this->assertNull(User::firstOrFail()->phone);
    }

    public function test_register_validation(): void
    {
        $this->postJson('/api/auth/parent/register', [])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'validation_failed')
            ->assertJsonStructure(['errors' => ['name', 'email', 'password']])
            ->assertJsonMissingPath('errors.phone');

        User::factory()->create(['email' => 'sara@teflora.test', 'phone' => '0501234567']);
        $this->postJson('/api/auth/parent/register', $this->payload(['password_confirmation' => 'different']))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email', 'phone', 'password']]);
        $this->assertSame(0, User::where('type', 'parent')->count());
    }

    public function test_parent_login(): void
    {
        User::factory()->parent()->create(['email' => 'sara@teflora.test', 'password' => 'secret-pass']);

        $res = $this->postJson('/api/auth/parent/login', ['email' => 'sara@teflora.test', 'password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('data.user.type', 'parent');
        $this->assertNotEmpty($res->json('data.token'));
    }

    public function test_staff_cannot_use_the_parent_login(): void
    {
        User::factory()->create(['email' => 'admin@teflora.test', 'password' => 'secret-pass']);
        User::factory()->employee()->create(['email' => 'emp@teflora.test', 'password' => 'secret-pass']);

        foreach (['admin@teflora.test', 'emp@teflora.test'] as $email) {
            $this->postJson('/api/auth/parent/login', ['email' => $email, 'password' => 'secret-pass'])
                ->assertStatus(401)
                ->assertJsonPath('reason', 'invalid_credentials');
        }
    }

    public function test_login_locks_after_wrong_passwords_and_rejects_inactive(): void
    {
        User::factory()->parent()->create(['email' => 'sara@teflora.test', 'password' => 'secret-pass']);
        User::factory()->parent()->status(UserStatus::Suspended)->create(['email' => 'off@teflora.test', 'password' => 'secret-pass']);
        $body = ['email' => 'sara@teflora.test', 'password' => 'wrong'];

        $this->postJson('/api/auth/parent/login', $body)->assertStatus(401)->assertJsonPath('data.attempts_left', 2);
        $this->postJson('/api/auth/parent/login', $body)->assertStatus(401);
        $this->postJson('/api/auth/parent/login', $body)->assertStatus(429)->assertJsonPath('reason', 'too_many_attempts');

        $this->postJson('/api/auth/parent/login', ['email' => 'off@teflora.test', 'password' => 'secret-pass'])
            ->assertForbidden()
            ->assertJsonPath('reason', 'account_inactive');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->parent()->create();
        $token = $user->createToken('phone')->plainTextToken;
        $user->createToken('laptop');

        $this->withToken($token)->postJson('/api/auth/parent/logout')->assertOk()->assertJsonPath('data', null);

        $this->assertSame(1, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/auth/parent/logout')->assertUnauthorized();
    }

    public function test_logout_is_for_parents_only(): void
    {
        $token = User::factory()->create()->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/parent/logout')->assertForbidden();
    }
}

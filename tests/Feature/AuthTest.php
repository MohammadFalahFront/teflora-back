<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attributes = []): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['email' => 'admin@teflora.test', 'password' => 'secret-pass', ...$attributes]);
        $user->assignRole(Role::SUPER_ADMIN);

        return $user;
    }

    public function test_login_returns_token_user_and_permissions(): void
    {
        $user = $this->admin();

        $res = $this->postJson('/api/auth/login', ['email' => 'admin@teflora.test', 'password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Signed in successfully')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'admin@teflora.test')
            ->assertJsonPath('data.user.type', 'admin')
            ->assertJsonPath('data.user.roles.0.name', Role::SUPER_ADMIN);

        $this->assertNotEmpty($res->json('data.token'));
        $this->assertContains('users.create', $res->json('data.user.permissions'));
        $this->assertNotNull($user->fresh()->last_login_at);

        // the token works
        $this->withToken($res->json('data.token'))->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@teflora.test');
    }

    public function test_wrong_password_counts_attempts_then_locks(): void
    {
        $this->admin();
        $body = ['email' => 'admin@teflora.test', 'password' => 'wrong'];

        $this->postJson('/api/auth/login', $body)->assertStatus(401)
            ->assertJsonPath('reason', 'invalid_credentials')
            ->assertJsonPath('data.attempts_left', 2);
        $this->postJson('/api/auth/login', $body)->assertJsonPath('data.attempts_left', 1);

        $this->postJson('/api/auth/login', $body)->assertStatus(429)
            ->assertJsonPath('reason', 'too_many_attempts');
        $this->assertGreaterThan(0, $this->postJson('/api/auth/login', $body)->json('data.retry_after'));

        // even the right password waits out the lockout
        $this->postJson('/api/auth/login', ['email' => 'admin@teflora.test', 'password' => 'secret-pass'])->assertStatus(429);
    }

    public function test_unknown_email_gives_the_same_answer(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'nobody@teflora.test', 'password' => 'x'])
            ->assertStatus(401)
            ->assertJsonPath('reason', 'invalid_credentials');
    }

    public function test_inactive_account_cannot_sign_in(): void
    {
        $this->admin(['status' => UserStatus::Suspended]);

        $this->postJson('/api/auth/login', ['email' => 'admin@teflora.test', 'password' => 'secret-pass'])
            ->assertForbidden()
            ->assertJsonPath('reason', 'account_inactive');
    }

    public function test_token_stops_working_when_account_is_deactivated(): void
    {
        $user = $this->admin();
        $token = $user->createToken('t')->plainTextToken;
        $user->update(['status' => UserStatus::Inactive]);

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertForbidden()
            ->assertJsonPath('reason', 'account_inactive');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = $this->admin();
        $token = $user->createToken('phone')->plainTextToken;
        $user->createToken('laptop');

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Signed out successfully');

        $this->assertSame(1, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_login_validation(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'validation_failed')
            ->assertJsonStructure(['errors' => ['email', 'password']]);
    }
}

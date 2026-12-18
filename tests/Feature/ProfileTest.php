<?php

namespace Tests\Feature;

use App\Models\Specialization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function employee(): User
    {
        return User::factory()->employee()->create([
            'name' => 'Sami', 'email' => 'sami@teflora.test', 'password' => 'old-secret-1', 'is_consultant' => true,
            'specialization_id' => Specialization::factory()->create()->id,
        ]);
    }

    public function test_show_and_update_own_details_only(): void
    {
        $user = $this->employee();
        $token = $user->createToken('t')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/profile')->assertOk()
            ->assertJsonPath('data.email', 'sami@teflora.test')
            ->assertJsonPath('data.is_consultant', true)
            ->assertJsonStructure(['data' => ['specialization' => ['id', 'name'], 'roles', 'permissions', 'has_signature']]);

        $this->withToken($token)->patchJson('/api/admin/profile', [
            'name' => 'Sami Ali', 'phone' => '0790000000', 'locale' => 'en',
            'is_consultant' => false, 'specialization_id' => null, 'type' => 'parent', 'status' => 'inactive',
        ])->assertOk()->assertJsonPath('data.name', 'Sami Ali');

        $user->refresh();
        $this->assertSame('0790000000', $user->phone);
        $this->assertSame('en', $user->locale);
        $this->assertTrue($user->is_consultant);          // not the employee's to change
        $this->assertNotNull($user->specialization_id);
        $this->assertSame('employee', $user->type->value);

        User::factory()->employee()->create(['email' => 'taken@teflora.test']);
        $this->withToken($token)->patchJson('/api/admin/profile', ['email' => 'taken@teflora.test'])->assertStatus(422);
    }

    public function test_change_password_keeps_this_session_only(): void
    {
        $user = $this->employee();
        $token = $user->createToken('here')->plainTextToken;
        $user->createToken('other-device');

        $this->withToken($token)->putJson('/api/admin/profile/password', [
            'current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->withToken($token)->putJson('/api/admin/profile/password', [
            'current_password' => 'old-secret-1', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertStatus(422);

        $this->withToken($token)->putJson('/api/admin/profile/password', [
            'current_password' => 'old-secret-1', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertOk();

        $this->assertSame(['here'], $user->tokens()->pluck('name')->all());
        $this->postJson('/api/auth/login', ['email' => 'sami@teflora.test', 'password' => 'new-secret-1'])->assertOk();
    }

    public function test_drawn_signature_png_is_stored(): void
    {
        Storage::fake('local');
        $user = $this->employee();
        $token = $user->createToken('t')->plainTextToken;
        // What the signature pad sends: a canvas PNG blob.
        $png = UploadedFile::fake()->createWithContent('signature.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        $this->withToken($token)->post('/api/admin/signature', ['signature' => $png], ['Accept' => 'application/json'])->assertOk();
        $this->withToken($token)->getJson('/api/admin/profile')->assertJsonPath('data.has_signature', true);
    }

    public function test_parent_cannot_use_it(): void
    {
        $parent = User::factory()->parent()->create();
        $this->withToken($parent->createToken('t')->plainTextToken)->getJson('/api/admin/profile')->assertForbidden();
    }
}

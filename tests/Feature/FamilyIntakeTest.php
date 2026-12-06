<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FamilyIntakeTest extends TestCase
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

    private function guardian(): Guardian
    {
        $user = User::factory()->parent()->create(['phone' => '+966500000002']);

        return Guardian::create([
            'user_id' => $user->id,
            'full_name' => ['ar' => 'أحمد محمد', 'en' => 'Ahmed Mohammed'],
        ]);
    }

    private function child(Guardian $guardian): Child
    {
        $child = Child::create([
            'file_no' => 'CH-01',
            'first_name' => ['ar' => 'ليان', 'en' => 'Layan'],
            'last_name' => ['ar' => 'أحمد', 'en' => 'Ahmed'],
            'date_of_birth' => '2020-03-15',
            'gender' => 'female',
        ]);
        $child->guardians()->attach($guardian->id, [
            'relationship' => 'mother',
            'is_primary' => true,
            'can_pickup' => true,
            'receives_notifications' => true,
        ]);

        return $child;
    }

    public function test_public_request_receives_a_tracking_reference(): void
    {
        $this->postJson('/api/booking-requests', [
            'guardian_name' => 'Parent Example',
            'phone' => '+966500000003',
            'child_name' => 'Child Example',
            'concerns' => 'Speech development',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.source', 'website')
            ->assertJsonPath('data.reference', fn ($reference) => str_starts_with($reference, 'TR-'));

        $this->assertDatabaseCount('booking_requests', 1);
    }

    public function test_guardian_creation_provisions_a_parent_account(): void
    {
        $this->actor();

        $this->postJson('/api/admin/guardians', [
            'full_name' => ['ar' => 'أحمد محمد', 'en' => 'Ahmed Mohammed'],
            'user' => [
                'email' => 'guardian@example.test',
                'phone' => '+966500000004',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
        ])->assertCreated()
            ->assertJsonPath('data.email', 'guardian@example.test')
            ->assertJsonPath('data.phone', '+966500000004');

        $this->assertDatabaseHas('users', ['email' => 'guardian@example.test', 'type' => 'parent']);
    }

    public function test_guardian_child_and_booking_request_admin_flow(): void
    {
        $this->actor();
        $guardian = $this->guardian();

        $child = $this->postJson('/api/admin/children', [
            'file_no' => 'CH-02',
            'first_name' => ['ar' => 'نور', 'en' => 'Noor'],
            'last_name' => ['ar' => 'أحمد', 'en' => 'Ahmed'],
            'date_of_birth' => '2021-06-01',
            'gender' => 'female',
            'guardians' => [[
                'guardian_id' => $guardian->id,
                'relationship' => 'mother',
                'is_primary' => true,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.guardians.0.is_primary', true)
            ->json('data');

        $request = $this->postJson('/api/booking-requests', [
            'guardian_name' => 'Parent Example',
            'phone' => '+966500000003',
            'child_name' => 'Child Example',
        ])->assertCreated()->json('data');

        $this->patchJson('/api/admin/booking-requests/'.$request['id'], [
            'status' => 'converted',
            'converted_child_id' => $child['id'],
            'internal_notes' => 'Contacted the family.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'converted')
            ->assertJsonPath('data.converted_child_id', $child['id']);

        $childList = $this->getJson('/api/admin/children?search=CH-02')->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertArrayNotHasKey('primary_diagnosis', $childList->json('data.0'));
        $requestList = $this->getJson('/api/admin/booking-requests')->assertOk();
        $this->assertArrayNotHasKey('concerns', $requestList->json('data.0'));
    }

    public function test_request_cannot_be_marked_converted_without_a_child(): void
    {
        $this->actor();
        $request = $this->postJson('/api/booking-requests', [
            'guardian_name' => 'Parent Example',
            'phone' => '+966500000003',
            'child_name' => 'Child Example',
        ])->assertCreated()->json('data');

        $this->patchJson('/api/admin/booking-requests/'.$request['id'], ['status' => 'converted'])
            ->assertUnprocessable()->assertJsonPath('reason', 'validation_failed');
    }

    public function test_children_are_permission_protected(): void
    {
        $this->actor(['children.index']);
        $this->getJson('/api/admin/children')->assertOk();
        $this->postJson('/api/admin/children', [])->assertForbidden();
    }
}

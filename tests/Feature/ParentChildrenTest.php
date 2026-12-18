<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentChildrenTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/me/children';

    private function payload(array $overrides = []): array
    {
        return [
            'first_name' => 'لين',
            'date_of_birth' => '2020-11-20',
            'gender' => 'female',
            'birth_place' => 'إربد',
            'national_id' => '2000999888',
            'nationality' => 'أردنية',
            'address' => 'إربد',
            ...$overrides,
        ];
    }

    public function test_parent_adds_and_sees_only_own_children(): void
    {
        $parent = User::factory()->parent()->create();
        Sanctum::actingAs($parent);
        $someoneElse = Child::factory()->create();

        $this->postJson(self::URL, $this->payload(['guardian_id' => $someoneElse->guardian_id]))
            ->assertCreated()
            ->assertJsonPath('data.guardian.id', $parent->id); // the payload cannot choose the guardian

        $this->getJson(self::URL)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(self::URL."/{$someoneElse->id}")->assertNotFound();
    }

    public function test_parent_edits_own_child_only(): void
    {
        $child = Child::factory()->create(['first_name' => 'لين']);
        $other = Child::factory()->create(['national_id' => '2000111222']);
        Sanctum::actingAs($child->guardian);

        $this->patchJson(self::URL."/{$child->id}", ['first_name' => 'لينا', 'address' => 'عمّان'])->assertOk()
            ->assertJsonPath('data.first_name', 'لينا')
            ->assertJsonPath('data.address', 'عمّان')
            ->assertJsonPath('data.full_name', 'لينا '.$child->guardian->name);
        $this->patchJson(self::URL."/{$child->id}", ['national_id' => '2000111222'])->assertStatus(422);
        $this->patchJson(self::URL."/{$child->id}", ['guardian_id' => $other->guardian_id])->assertOk();
        $this->assertSame($child->guardian_id, $child->refresh()->guardian_id); // the guardian cannot be changed
        $this->patchJson(self::URL."/{$other->id}", ['first_name' => 'x'])->assertNotFound();
    }

    public function test_child_details_include_requests_and_appointments(): void
    {
        $child = Child::factory()->create();
        Sanctum::actingAs($child->guardian);
        $this->postJson("/api/me/children/{$child->id}/consultation-requests", ['main_concern' => 'لا يتكلم جملًا كاملة'])->assertCreated();

        $this->getJson(self::URL."/{$child->id}")->assertOk()
            ->assertJsonCount(1, 'data.consultation_requests')
            ->assertJsonPath('data.consultation_requests.0.status', 'pending')
            ->assertJsonPath('data.consultation_requests.0.appointment', null)
            ->assertJsonPath('data.appointments', [])
            ->assertJsonPath('data.attachments', []);
    }

    public function test_parent_uploads_and_downloads_own_attachment(): void
    {
        Storage::fake(ChildAttachment::DISK);
        $child = Child::factory()->create();
        Sanctum::actingAs($child->guardian);

        $id = $this->postJson(self::URL."/{$child->id}/attachments", ['file' => UploadedFile::fake()->create('scan.png', 50, 'image/png')])
            ->assertCreated()->json('data.id');
        $this->get(self::URL."/{$child->id}/attachments/{$id}")->assertOk();

        Sanctum::actingAs(User::factory()->parent()->create());
        $this->get(self::URL."/{$child->id}/attachments/{$id}")->assertNotFound();
        $this->postJson(self::URL."/{$child->id}/attachments", ['file' => UploadedFile::fake()->create('x.png', 50, 'image/png')])->assertNotFound();
    }

    public function test_staff_cannot_use_the_portal_routes(): void
    {
        Sanctum::actingAs(User::factory()->employee()->create());

        $this->getJson(self::URL)->assertForbidden();
    }
}

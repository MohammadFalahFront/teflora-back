<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildAttachment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChildManagementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/children';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake(ChildAttachment::DISK);
    }

    private function actor(?array $permissions = null): User
    {
        $user = User::factory()->employee()->create();
        $permissions === null ? $user->assignRole(Role::SUPER_ADMIN) : $user->givePermissionTo($permissions);
        Sanctum::actingAs($user);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return [
            'guardian_id' => User::factory()->parent()->create(['name' => 'محمد فلاح'])->id,
            'first_name' => 'يزن',
            'date_of_birth' => '2021-05-04',
            'gender' => 'male',
            'birth_place' => 'عمّان',
            'national_id' => '2000123456',
            'nationality' => 'أردني',
            'address' => 'عمّان - الجبيهة',
            ...$overrides,
        ];
    }

    public function test_create_child_with_file_number(): void
    {
        $actor = $this->actor(['children.create']);

        $this->postJson(self::URL, $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.file_no', 'C-00001')
            ->assertJsonPath('data.full_name', 'يزن محمد فلاح')
            ->assertJsonPath('data.created_by.id', $actor->id)
            ->assertJsonPath('data.attachments', []);
    }

    public function test_every_field_is_required_and_guardian_must_be_a_parent(): void
    {
        $actor = $this->actor(['children.create']);

        $this->postJson(self::URL, [])->assertStatus(422)->assertJsonStructure(['errors' => [
            'guardian_id', 'first_name', 'date_of_birth',
            'gender', 'birth_place', 'national_id', 'nationality', 'address',
        ]]);
        $this->postJson(self::URL, $this->payload(['guardian_id' => $actor->id]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['guardian_id']]);
        $this->postJson(self::URL, $this->payload(['date_of_birth' => now()->addDay()->toDateString()]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['date_of_birth']]);
    }

    public function test_national_id_is_unique(): void
    {
        $this->actor(['children.create', 'children.update']);
        $other = Child::factory()->create(['national_id' => '2000123456']);

        $this->postJson(self::URL, $this->payload())->assertStatus(422)->assertJsonStructure(['errors' => ['national_id']]);
        $this->patchJson(self::URL."/{$other->id}", ['national_id' => '2000123456'])->assertOk();
    }

    public function test_list_search_and_filters(): void
    {
        $this->actor(['children.index']);
        $father = User::factory()->parent()->create(['name' => 'محمد فلاح']);
        $yazan = Child::factory()->create(['first_name' => 'يزن', 'gender' => 'male', 'guardian_id' => $father->id]);
        Child::factory()->create(['first_name' => 'لين', 'gender' => 'female']);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson(self::URL."?guardian_id={$father->id}")->assertJsonPath('data.0.full_name', 'يزن محمد فلاح');
        $this->getJson(self::URL.'?search='.urlencode('يزن فلاح'))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $yazan->id);
        $this->getJson(self::URL.'?search='.$yazan->file_no)->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?gender=female')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.gender', 'female');
        $this->getJson(self::URL."?guardian_id={$yazan->guardian_id}")->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?gender=other')->assertStatus(422);
    }

    public function test_move_child_to_another_guardian_and_delete(): void
    {
        $this->actor(['children.update', 'children.delete', 'children.show']);
        $child = Child::factory()->create();
        $newGuardian = User::factory()->parent()->create();

        $this->patchJson(self::URL."/{$child->id}", ['guardian_id' => $newGuardian->id])
            ->assertOk()->assertJsonPath('data.guardian.id', $newGuardian->id);

        $this->deleteJson(self::URL."/{$child->id}")->assertOk();
        $this->assertSoftDeleted('children', ['id' => $child->id]);
        $this->getJson(self::URL."/{$child->id}")->assertNotFound();
    }

    public function test_attachments_upload_download_delete(): void
    {
        $this->actor(['children.update', 'children.show']);
        $child = Child::factory()->create();

        $id = $this->postJson(self::URL."/{$child->id}/attachments", [
            'file' => UploadedFile::fake()->create('report.pdf', 500, 'application/pdf'),
            'title' => 'تقرير طبي',
        ])->assertCreated()->assertJsonPath('data.title', 'تقرير طبي')->assertJsonPath('data.original_name', 'report.pdf')->json('data.id');

        $path = ChildAttachment::find($id)->path;
        Storage::disk(ChildAttachment::DISK)->assertExists($path);
        $this->get(self::URL."/{$child->id}/attachments/{$id}")->assertOk()->assertDownload('report.pdf');

        $this->deleteJson(self::URL."/{$child->id}/attachments/{$id}")->assertOk();
        Storage::disk(ChildAttachment::DISK)->assertMissing($path);
    }

    public function test_attachment_rules(): void
    {
        $this->actor(['children.update']);
        $child = Child::factory()->create();
        $other = Child::factory()->create();
        $url = self::URL."/{$child->id}/attachments";

        $this->postJson($url, ['file' => UploadedFile::fake()->create('a.exe', 10)])->assertStatus(422);
        $this->postJson($url, ['file' => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')])->assertStatus(422);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson($url, ['file' => UploadedFile::fake()->create("p{$i}.jpg", 50, 'image/jpeg')])->assertCreated();
        }
        $this->postJson($url, ['file' => UploadedFile::fake()->create('p11.jpg', 50, 'image/jpeg')])
            ->assertStatus(422)->assertJsonPath('reason', 'attachments_limit');

        // An attachment is only reachable through its own child.
        $attachment = $child->attachments()->first();
        $this->deleteJson(self::URL."/{$other->id}/attachments/{$attachment->id}")->assertNotFound();
    }
}

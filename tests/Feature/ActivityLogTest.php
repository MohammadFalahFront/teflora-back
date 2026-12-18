<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Child;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/activity-log';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->employee()->create(['name' => 'Admin']);
        $admin->givePermissionTo(['activity_log.index', 'roles.create', 'roles.update', 'children.index', 'children.show']);

        return $admin;
    }

    public function test_sign_ins_are_logged(): void
    {
        $user = User::factory()->employee()->create(['email' => 'a@teflora.test', 'password' => 'secret-pass']);

        $this->postJson('/api/auth/login', ['email' => 'a@teflora.test', 'password' => 'wrong-pass'])->assertStatus(401);
        $this->postJson('/api/auth/login', ['email' => 'nobody@teflora.test', 'password' => 'wrong-pass'])->assertStatus(401);
        $token = $this->postJson('/api/auth/login', ['email' => 'a@teflora.test', 'password' => 'secret-pass'])->assertOk()->json('data.token');
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $logs = ActivityLog::where('module', 'auth')->orderBy('id')->get();
        $this->assertSame(['login_failed', 'login_failed', 'login', 'logout'], $logs->pluck('action')->all());
        $this->assertNull($logs[0]->user_id);                       // whoever typed the password is unknown
        $this->assertSame($user->id, $logs[0]->subject_id);          // the account they tried
        $this->assertSame('nobody@teflora.test', $logs[1]->subject_label);
        $this->assertSame($user->id, $logs[2]->user_id);
        // Signing in touches last_login_at only: no "user updated" line.
        $this->assertSame(0, ActivityLog::where('module', 'users')->where('action', 'updated')->count());
    }

    public function test_changes_are_logged_merged_and_masked(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);
        $parent = User::factory()->parent()->create(['name' => 'Parent']);
        $child = Child::factory()->create(['guardian_id' => $parent->id, 'first_name' => 'Ali', 'gender' => 'male']);

        $created = ActivityLog::where('module', 'children')->where('action', 'created')->sole();
        $this->assertSame('Admin', $created->user_name);
        $this->assertSame('Ali Parent', $created->subject_label);
        $this->assertSame([null, 'Ali'], $created->changes['first_name']);
        $this->assertSame('guardians', ActivityLog::where('subject_id', $parent->id)->where('subject_type', $parent->getMorphClass())->value('module'));

        $this->assertSame(sprintf('C-%05d', $child->id), $created->changes['file_no'][1]); // set right after creation: same line
        $this->travel(11)->minutes();

        // Two quick edits by the same person are one line: first old value, last new value.
        $child->update(['first_name' => 'Aly']);
        $child->update(['first_name' => 'Alaa', 'address' => 'Amman']);
        $edit = ActivityLog::where('module', 'children')->where('action', 'updated')->sole();
        $this->assertSame(['Ali', 'Alaa'], $edit->changes['first_name']);
        $this->assertArrayHasKey('address', $edit->changes);
        // Back to where it started: the line goes away.
        $child->update(['first_name' => 'Ali', 'address' => $edit->changes['address'][0]]);
        $this->assertSame(0, ActivityLog::where('module', 'children')->where('action', 'updated')->count());
        // Another person in between starts a new line.
        $child->update(['first_name' => 'Aly']);
        Sanctum::actingAs(User::factory()->employee()->create());
        $child->update(['first_name' => 'Alaa']);
        Sanctum::actingAs($admin);
        $child->update(['first_name' => 'Ali']);
        $this->assertSame(3, ActivityLog::where('module', 'children')->where('action', 'updated')->count());

        // A password and a report's text are logged as changed, never with their values.
        $parent->update(['password' => 'new-secret-1']);
        $this->assertSame(['•••', '•••'], ActivityLog::where('module', 'guardians')->where('action', 'updated')->latest('id')->first()->changes['password']);
        $report = Report::create(['reference' => 'RP-1', 'child_id' => $child->id, 'guardian_id' => $parent->id, 'status' => 'draft',
            'consultation_ids' => [], 'assessment_ids' => [], 'content' => ['conclusion' => 'secret'], 'created_by' => $admin->id]);
        $this->assertSame([null, '•••'], ActivityLog::where('module', 'reports')->where('action', 'created')->sole()->changes['content']);
        $this->travel(11)->minutes();
        $report->update(['content' => ['conclusion' => 'changed']]);
        $this->assertSame(['•••', '•••'], ActivityLog::where('module', 'reports')->where('action', 'updated')->sole()->changes['content']);
        $this->assertStringNotContainsString('secret', json_encode(ActivityLog::where('module', 'reports')->pluck('changes')));

        $child->delete();
        $deleted = ActivityLog::where('module', 'children')->where('action', 'deleted')->sole();
        $this->assertSame(['Ali', null], $deleted->changes['first_name']);
    }

    public function test_role_permissions_join_the_role_line(): void
    {
        Sanctum::actingAs($this->admin());
        $id = $this->postJson('/api/admin/roles', ['name' => 'Reception', 'permissions' => ['children.index']])->assertCreated()->json('data.id');
        $line = ActivityLog::where('module', 'roles')->sole();
        $this->assertSame('created', $line->action);
        $this->assertSame([null, ['children.index']], $line->changes['permissions']);

        $this->travel(11)->minutes();
        $this->patchJson("/api/admin/roles/{$id}", ['permissions' => ['children.index', 'children.show']])->assertOk();
        $edit = ActivityLog::where('module', 'roles')->where('action', 'updated')->sole();
        $this->assertSame([['children.index'], ['children.index', 'children.show']], $edit->changes['permissions']);
    }

    public function test_list_filters_and_access(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);
        $parent = User::factory()->parent()->create(['name' => 'Parent']);
        Child::factory()->create(['guardian_id' => $parent->id, 'first_name' => 'Zaid']);
        ActivityLog::query()->update(['created_at' => '2026-12-01 10:00:00']);
        Child::factory()->create(['guardian_id' => $parent->id, 'first_name' => 'Omar']);

        $this->getJson(self::URL.'?module=children')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.subject.label', 'Omar Parent')
            ->assertJsonPath('data.0.user.name', 'Admin')
            ->assertJsonPath('data.0.subject.type', 'Child');
        $this->getJson(self::URL.'?search=Zaid')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?action=created&module=guardians')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?date_from=2026-12-01&date_to=2026-12-01&module=children')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson(self::URL.'?user_id='.$admin->id)->assertOk()->assertJsonPath('meta.total', 3);
        $this->getJson(self::URL.'?module=nope')->assertStatus(422);
        $this->getJson(self::URL.'/users')->assertOk()->assertJsonPath('data.0.name', 'Admin');
        $id = ActivityLog::value('id');
        $this->getJson(self::URL."/{$id}")->assertOk()->assertJsonPath('data.id', $id);

        Sanctum::actingAs(User::factory()->employee()->create());
        $this->getJson(self::URL)->assertForbidden();
        Sanctum::actingAs($parent);
        $this->getJson(self::URL)->assertForbidden();
    }
}

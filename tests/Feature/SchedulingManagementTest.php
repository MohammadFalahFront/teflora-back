<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use App\Models\WorkingHour;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchedulingManagementTest extends TestCase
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

    public function test_room_and_holiday_resources_support_search_pagination_and_crud(): void
    {
        $this->actor();

        $firstRoom = $this->postJson('/api/admin/rooms', [
            'name' => ['ar' => 'غرفة النطق', 'en' => 'Speech room'],
            'type' => 'therapy',
            'capacity' => 2,
            'has_camera' => true,
        ])->assertCreated()->assertJsonPath('data.name', 'Speech room')
            ->assertJsonPath('data.name_translations.ar', 'غرفة النطق')
            ->json('data');

        $this->postJson('/api/admin/rooms', [
            'name' => ['ar' => 'غرفة اللعب', 'en' => 'Play room'],
            'type' => 'group',
            'capacity' => 4,
        ])->assertCreated();

        $this->getJson('/api/admin/rooms?search=Speech&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $firstRoom['id']);

        $holiday = $this->postJson('/api/admin/holidays', [
            'name' => ['ar' => 'إجازة المركز', 'en' => 'Center holiday'],
            'start_date' => '2030-01-01',
            'end_date' => '2030-01-02',
            'is_recurring' => true,
        ])->assertCreated()->json('data');

        $this->patchJson('/api/admin/rooms/'.$firstRoom['id'], [
            'capacity' => 3,
        ])->assertOk()->assertJsonPath('data.capacity', 3);

        $this->deleteJson('/api/admin/holidays/'.$holiday['id'])->assertOk();
        $this->deleteJson('/api/admin/rooms/'.$firstRoom['id'])->assertOk();
    }

    public function test_booking_capacity_and_child_conflicts_are_enforced_for_same_slot(): void
    {
        $this->actor();
        $employeeUser = User::factory()->employee()->create();
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'employee_no' => 'EMP-SCHED-01',
            'full_name' => ['ar' => 'سارة علي', 'en' => 'Sara Ali'],
            'status' => 'active',
        ]);
        $room = $this->postJson('/api/admin/rooms', [
            'name' => ['ar' => 'غرفة جماعية', 'en' => 'Group room'],
            'type' => 'group',
            'capacity' => 2,
        ])->assertCreated()->json('data');

        $startsAt = now()->addDays(3)->startOfDay()->addHours(10);
        $endsAt = $startsAt->copy()->addHour();
        $slot = $this->postJson('/api/admin/availability-slots', [
            'employee_id' => $employee->id,
            'room_id' => $room['id'],
            'allowed_types' => ['consultation'],
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $endsAt->toDateTimeString(),
            'capacity' => 2,
            'status' => 'available',
        ])->assertCreated()->json('data');

        $children = collect(range(1, 3))->map(fn (int $number) => Child::create([
            'file_no' => sprintf('CH-SCHED-%02d', $number),
            'first_name' => ['ar' => 'طفل '.$number, 'en' => 'Child '.$number],
            'last_name' => ['ar' => 'علي', 'en' => 'Ali'],
            'date_of_birth' => '2020-03-15',
            'gender' => 'female',
        ]));

        $createBooking = fn (Child $child) => $this->postJson('/api/admin/bookings', [
            'child_id' => $child->id,
            'type' => 'consultation',
            'availability_slot_id' => $slot['id'],
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $endsAt->toDateTimeString(),
        ]);

        $firstBooking = $createBooking($children[0])->assertCreated()->json('data');
        $this->getJson('/api/admin/availability-slots/options')
            ->assertOk()
            ->assertJsonPath('data.0.capacity', 2)
            ->assertJsonPath('data.0.bookings_count', 1);
        $this->getJson('/api/admin/bookings?search=Child%201')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.child_name', 'Child 1 Ali');
        $this->getJson('/api/admin/bookings/'.$firstBooking['id'])
            ->assertOk()
            ->assertJsonPath('data.availability_slot_id', $slot['id']);
        $createBooking($children[0])->assertStatus(409)->assertJsonPath('reason', 'booking_conflict');
        $secondBooking = $createBooking($children[1])->assertCreated()->json('data');
        $createBooking($children[2])->assertStatus(409)->assertJsonPath('reason', 'slot_capacity');

        $this->patchJson('/api/admin/bookings/'.$firstBooking['id'], [
            'child_id' => $children[1]->id,
        ])->assertStatus(409)->assertJsonPath('reason', 'booking_conflict');
        $this->patchJson('/api/admin/bookings/'.$firstBooking['id'], [
            'acceptance' => 'rejected',
        ])->assertOk();
        $this->patchJson('/api/admin/bookings/'.$secondBooking['id'], [
            'acceptance' => 'rejected',
        ])->assertOk();
        $createBooking($children[2])->assertCreated();
        $this->patchJson('/api/admin/bookings/'.$secondBooking['id'], [
            'acceptance' => 'pending',
        ])->assertOk();
        $this->patchJson('/api/admin/bookings/'.$firstBooking['id'], [
            'acceptance' => 'pending',
        ])->assertStatus(409)->assertJsonPath('reason', 'slot_capacity');
    }

    public function test_center_hours_fallback_and_recurring_leap_day_holidays(): void
    {
        $this->actor();
        $shift = Shift::create(['name' => ['ar' => 'صباحي', 'en' => 'Morning']]);
        $employeeUser = User::factory()->employee()->create();
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'employee_no' => 'EMP-SCHED-02',
            'full_name' => ['ar' => 'سارة علي', 'en' => 'Sara Ali'],
            'shift_id' => $shift->id,
            'status' => 'active',
        ]);
        $workingDay = Carbon::parse('2032-06-07');
        WorkingHour::create([
            'day_of_week' => $workingDay->dayOfWeek,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $this->postJson('/api/admin/availability-slots', [
            'employee_id' => $employee->id,
            'allowed_types' => ['consultation'],
            'starts_at' => '2032-06-07 10:00:00',
            'ends_at' => '2032-06-07 11:00:00',
            'capacity' => 1,
        ])->assertCreated();

        $this->postJson('/api/admin/availability-slots', [
            'employee_id' => $employee->id,
            'allowed_types' => ['consultation'],
            'starts_at' => '2032-06-07 13:00:00',
            'ends_at' => '2032-06-07 14:00:00',
            'capacity' => 1,
        ])->assertUnprocessable()->assertJsonPath('reason', 'invalid_working_hours');

        $holiday = Holiday::create([
            'name' => ['ar' => 'عطلة كبيسة', 'en' => 'Leap day'],
            'start_date' => '2032-02-29',
            'end_date' => '2032-02-29',
            'is_recurring' => true,
        ]);

        $this->postJson('/api/admin/availability-slots', [
            'employee_id' => $employee->id,
            'allowed_types' => ['consultation'],
            'starts_at' => '2032-02-29 10:00:00',
            'ends_at' => '2032-02-29 11:00:00',
            'capacity' => 1,
        ])->assertUnprocessable()->assertJsonPath('reason', 'holiday');

        $this->postJson('/api/admin/availability-slots', [
            'employee_id' => $employee->id,
            'allowed_types' => ['consultation'],
            'starts_at' => '2033-02-28 10:00:00',
            'ends_at' => '2033-02-28 11:00:00',
            'capacity' => 1,
        ])->assertCreated();

        $holiday->delete();
    }

    public function test_scheduling_routes_enforce_resource_permissions(): void
    {
        $this->actor(['rooms.index']);

        $this->getJson('/api/admin/rooms')->assertOk();
        $this->postJson('/api/admin/rooms', [
            'name' => ['ar' => 'غرفة', 'en' => 'Room'],
            'type' => 'therapy',
            'capacity' => 1,
        ])->assertForbidden();
    }
}

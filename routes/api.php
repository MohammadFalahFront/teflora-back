<?php

use App\Http\Controllers\Api\Admin\ClinicalController;
use App\Http\Controllers\Api\Admin\FamilyController;
use App\Http\Controllers\Api\Admin\OrganizationController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\SchedulingController;
use App\Http\Controllers\Api\Admin\SpecializationController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\ParentAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes — RESTful, no version prefix:  /api/{resource}[/{id}][/{action}]
|--------------------------------------------------------------------------
*/

// ---- Public ------------------------------------------------------------------
Route::post('/booking-requests', [FamilyController::class, 'storeBookingRequest'])->middleware('throttle:5,1');

// ---- Auth --------------------------------------------------------------------
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Parent portal
    Route::prefix('parent')->group(function () {
        Route::post('/register', [ParentAuthController::class, 'register'])->middleware('throttle:10,1,parent-register');
        Route::post('/login', [ParentAuthController::class, 'login']);
        Route::post('/logout', [ParentAuthController::class, 'logout'])->middleware(['auth:sanctum', 'active', 'user.type:parent']);
    });
});

// ---- Me (signed in) ----------------------------------------------------------
Route::middleware(['auth:sanctum', 'active'])->prefix('me')->group(function () {
    //
});

// ---- Admin -------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'active', 'user.type:admin,employee'])->prefix('admin')->group(function () {
    // Users
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.index');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create');
    Route::get('/users/{user}', [UserController::class, 'show'])->whereNumber('user')->middleware('permission:users.show');
    Route::patch('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->middleware('permission:users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->middleware('permission:users.delete');

    // Roles
    Route::get('/roles/options', [RoleController::class, 'options']);
    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.create');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->whereNumber('role')->middleware('permission:roles.show');
    Route::patch('/roles/{role}', [RoleController::class, 'update'])->whereNumber('role')->middleware('permission:roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->whereNumber('role')->middleware('permission:roles.delete');

    // Permissions
    Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('permission:permissions.index');

    // Specializations
    Route::get('/specializations/options', [SpecializationController::class, 'options']);
    Route::get('/specializations', [SpecializationController::class, 'index'])->middleware('permission:specializations.index');
    Route::post('/specializations', [SpecializationController::class, 'store'])->middleware('permission:specializations.create');
    Route::get('/specializations/{specialization}', [SpecializationController::class, 'show'])->whereNumber('specialization')->middleware('permission:specializations.show');
    Route::patch('/specializations/{specialization}', [SpecializationController::class, 'update'])->whereNumber('specialization')->middleware('permission:specializations.update');
    Route::delete('/specializations/{specialization}', [SpecializationController::class, 'destroy'])->whereNumber('specialization')->middleware('permission:specializations.delete');

    // Organization
    Route::get('/departments/options', [OrganizationController::class, 'departmentOptions']);
    Route::get('/departments', [OrganizationController::class, 'departments'])->middleware('permission:departments.index');
    Route::post('/departments', [OrganizationController::class, 'storeDepartment'])->middleware('permission:departments.create');
    Route::get('/departments/{department}', [OrganizationController::class, 'department'])->whereNumber('department')->middleware('permission:departments.show');
    Route::patch('/departments/{department}', [OrganizationController::class, 'updateDepartment'])->whereNumber('department')->middleware('permission:departments.update');
    Route::delete('/departments/{department}', [OrganizationController::class, 'destroyDepartment'])->whereNumber('department')->middleware('permission:departments.delete');

    Route::get('/positions/options', [OrganizationController::class, 'positionOptions']);
    Route::get('/positions', [OrganizationController::class, 'positions'])->middleware('permission:positions.index');
    Route::post('/positions', [OrganizationController::class, 'storePosition'])->middleware('permission:positions.create');
    Route::get('/positions/{position}', [OrganizationController::class, 'position'])->whereNumber('position')->middleware('permission:positions.show');
    Route::patch('/positions/{position}', [OrganizationController::class, 'updatePosition'])->whereNumber('position')->middleware('permission:positions.update');
    Route::delete('/positions/{position}', [OrganizationController::class, 'destroyPosition'])->whereNumber('position')->middleware('permission:positions.delete');

    Route::get('/shifts/options', [OrganizationController::class, 'shiftOptions']);
    Route::get('/shifts', [OrganizationController::class, 'shifts'])->middleware('permission:shifts.index');
    Route::post('/shifts', [OrganizationController::class, 'storeShift'])->middleware('permission:shifts.create');
    Route::get('/shifts/{shift}', [OrganizationController::class, 'shift'])->whereNumber('shift')->middleware('permission:shifts.show');
    Route::patch('/shifts/{shift}', [OrganizationController::class, 'updateShift'])->whereNumber('shift')->middleware('permission:shifts.update');
    Route::delete('/shifts/{shift}', [OrganizationController::class, 'destroyShift'])->whereNumber('shift')->middleware('permission:shifts.delete');

    Route::get('/employees/options', [OrganizationController::class, 'employeeOptions']);
    Route::get('/employees', [OrganizationController::class, 'employees'])->middleware('permission:employees.index');
    Route::post('/employees', [OrganizationController::class, 'storeEmployee'])->middleware('permission:employees.create');
    Route::get('/employees/{employee}', [OrganizationController::class, 'employee'])->whereNumber('employee')->middleware('permission:employees.show');
    Route::patch('/employees/{employee}', [OrganizationController::class, 'updateEmployee'])->whereNumber('employee')->middleware('permission:employees.update');
    Route::delete('/employees/{employee}', [OrganizationController::class, 'destroyEmployee'])->whereNumber('employee')->middleware('permission:employees.delete');

    // Families
    Route::get('/guardians/options', [FamilyController::class, 'guardianOptions'])->middleware('permission:children.create');
    Route::get('/guardians', [FamilyController::class, 'guardians'])->middleware('permission:guardians.index');
    Route::post('/guardians', [FamilyController::class, 'storeGuardian'])->middleware('permission:guardians.create');
    Route::get('/guardians/{guardian}', [FamilyController::class, 'guardian'])->whereNumber('guardian')->middleware('permission:guardians.show');
    Route::patch('/guardians/{guardian}', [FamilyController::class, 'updateGuardian'])->whereNumber('guardian')->middleware('permission:guardians.update');
    Route::delete('/guardians/{guardian}', [FamilyController::class, 'destroyGuardian'])->whereNumber('guardian')->middleware('permission:guardians.delete');

    Route::get('/children/options', [FamilyController::class, 'childOptions'])->middleware('permission:booking_requests.update|children.index|children.create|children.update|consultations.index|required_assessments.index|assessments.index|recommendations.index|reports.index|iep_plans.index');
    Route::get('/children', [FamilyController::class, 'children'])->middleware('permission:children.index');
    Route::post('/children', [FamilyController::class, 'storeChild'])->middleware('permission:children.create');
    Route::get('/children/{child}', [FamilyController::class, 'child'])->whereNumber('child')->middleware('permission:children.show');
    Route::patch('/children/{child}', [FamilyController::class, 'updateChild'])->whereNumber('child')->middleware('permission:children.update');
    Route::delete('/children/{child}', [FamilyController::class, 'destroyChild'])->whereNumber('child')->middleware('permission:children.delete');

    Route::get('/booking-requests', [FamilyController::class, 'bookingRequests'])->middleware('permission:booking_requests.index');
    Route::get('/booking-requests/{bookingRequest}', [FamilyController::class, 'bookingRequest'])->whereNumber('bookingRequest')->middleware('permission:booking_requests.show');
    Route::patch('/booking-requests/{bookingRequest}', [FamilyController::class, 'updateBookingRequest'])->whereNumber('bookingRequest')->middleware('permission:booking_requests.update');
    Route::delete('/booking-requests/{bookingRequest}', [FamilyController::class, 'destroyBookingRequest'])->whereNumber('bookingRequest')->middleware('permission:booking_requests.delete');

    // Scheduling
    Route::get('/working-hours', [SchedulingController::class, 'workingHours'])->middleware('permission:working_hours.index');
    Route::post('/working-hours', [SchedulingController::class, 'storeWorkingHour'])->middleware('permission:working_hours.create');
    Route::get('/working-hours/{workingHour}', [SchedulingController::class, 'workingHour'])->whereNumber('workingHour')->middleware('permission:working_hours.show');
    Route::patch('/working-hours/{workingHour}', [SchedulingController::class, 'updateWorkingHour'])->whereNumber('workingHour')->middleware('permission:working_hours.update');
    Route::delete('/working-hours/{workingHour}', [SchedulingController::class, 'destroyWorkingHour'])->whereNumber('workingHour')->middleware('permission:working_hours.delete');

    Route::get('/holidays', [SchedulingController::class, 'holidays'])->middleware('permission:holidays.index');
    Route::post('/holidays', [SchedulingController::class, 'storeHoliday'])->middleware('permission:holidays.create');
    Route::get('/holidays/{holiday}', [SchedulingController::class, 'holiday'])->whereNumber('holiday')->middleware('permission:holidays.show');
    Route::patch('/holidays/{holiday}', [SchedulingController::class, 'updateHoliday'])->whereNumber('holiday')->middleware('permission:holidays.update');
    Route::delete('/holidays/{holiday}', [SchedulingController::class, 'destroyHoliday'])->whereNumber('holiday')->middleware('permission:holidays.delete');

    Route::get('/rooms/options', [SchedulingController::class, 'roomOptions'])->middleware('permission:availability_slots.create|availability_slots.update');
    Route::get('/rooms', [SchedulingController::class, 'rooms'])->middleware('permission:rooms.index');
    Route::post('/rooms', [SchedulingController::class, 'storeRoom'])->middleware('permission:rooms.create');
    Route::get('/rooms/{room}', [SchedulingController::class, 'room'])->whereNumber('room')->middleware('permission:rooms.show');
    Route::patch('/rooms/{room}', [SchedulingController::class, 'updateRoom'])->whereNumber('room')->middleware('permission:rooms.update');
    Route::delete('/rooms/{room}', [SchedulingController::class, 'destroyRoom'])->whereNumber('room')->middleware('permission:rooms.delete');

    Route::get('/programs/options', [SchedulingController::class, 'programOptions'])->middleware('permission:services.create|services.update');
    Route::get('/programs', [SchedulingController::class, 'programs'])->middleware('permission:programs.index');
    Route::post('/programs', [SchedulingController::class, 'storeProgram'])->middleware('permission:programs.create');
    Route::get('/programs/{program}', [SchedulingController::class, 'program'])->whereNumber('program')->middleware('permission:programs.show');
    Route::patch('/programs/{program}', [SchedulingController::class, 'updateProgram'])->whereNumber('program')->middleware('permission:programs.update');
    Route::delete('/programs/{program}', [SchedulingController::class, 'destroyProgram'])->whereNumber('program')->middleware('permission:programs.delete');

    Route::get('/services/options', [SchedulingController::class, 'serviceOptions'])->middleware('permission:bookings.create|bookings.update');
    Route::get('/services', [SchedulingController::class, 'services'])->middleware('permission:services.index');
    Route::post('/services', [SchedulingController::class, 'storeService'])->middleware('permission:services.create');
    Route::get('/services/{service}', [SchedulingController::class, 'service'])->whereNumber('service')->middleware('permission:services.show');
    Route::patch('/services/{service}', [SchedulingController::class, 'updateService'])->whereNumber('service')->middleware('permission:services.update');
    Route::delete('/services/{service}', [SchedulingController::class, 'destroyService'])->whereNumber('service')->middleware('permission:services.delete');

    Route::get('/availability-slots/options', [SchedulingController::class, 'availabilitySlotOptions'])->middleware('permission:bookings.create|bookings.update');
    Route::get('/availability-slots', [SchedulingController::class, 'availabilitySlots'])->middleware('permission:availability_slots.index');
    Route::post('/availability-slots', [SchedulingController::class, 'storeAvailabilitySlot'])->middleware('permission:availability_slots.create');
    Route::get('/availability-slots/{availabilitySlot}', [SchedulingController::class, 'availabilitySlot'])->whereNumber('availabilitySlot')->middleware('permission:availability_slots.show');
    Route::patch('/availability-slots/{availabilitySlot}', [SchedulingController::class, 'updateAvailabilitySlot'])->whereNumber('availabilitySlot')->middleware('permission:availability_slots.update');
    Route::delete('/availability-slots/{availabilitySlot}', [SchedulingController::class, 'destroyAvailabilitySlot'])->whereNumber('availabilitySlot')->middleware('permission:availability_slots.delete');

    Route::get('/booking-options/children', [SchedulingController::class, 'bookingChildOptions'])->middleware('permission:bookings.create|bookings.update');
    Route::get('/booking-options/guardians', [SchedulingController::class, 'bookingGuardianOptions'])->middleware('permission:bookings.create|bookings.update');
    Route::get('/bookings', [SchedulingController::class, 'bookings'])->middleware('permission:bookings.index');
    Route::post('/bookings', [SchedulingController::class, 'storeBooking'])->middleware('permission:bookings.create');
    Route::get('/bookings/{booking}', [SchedulingController::class, 'booking'])->whereNumber('booking')->middleware('permission:bookings.show');
    Route::patch('/bookings/{booking}', [SchedulingController::class, 'updateBooking'])->whereNumber('booking')->middleware('permission:bookings.update');
    Route::delete('/bookings/{booking}', [SchedulingController::class, 'destroyBooking'])->whereNumber('booking')->middleware('permission:bookings.delete');

    // Clinical workflow and editable assessment banks.
    Route::prefix('clinical')->controller(ClinicalController::class)->group(function () {
        Route::get('/{resource}/options', 'options')->whereIn('resource', [
            'assessment_tools', 'assessment_age_groups', 'assessment_domains', 'assessment_goals',
            'assessment_items', 'assessment_score_options', 'consultations', 'required_assessments',
            'assessments', 'recommendations', 'reports', 'iep_plans', 'iep_goals',
        ]);
        Route::get('/assessments/{record}/workspace', 'assessmentWorkspace')->whereNumber('record');
        Route::put('/assessments/{record}/results', 'saveResults')->whereNumber('record');
        Route::post('/iep_plans/{record}/generate-goals', 'generatePlanGoals')->whereNumber('record');
        Route::post('/{resource}/{record}/{action}', 'transition')
            ->whereIn('resource', ['assessments', 'recommendations', 'reports', 'iep_plans'])
            ->whereIn('action', ['submit', 'approve', 'publish'])
            ->whereNumber('record');
        Route::get('/{resource}', 'index')->whereIn('resource', [
            'assessment_tools', 'assessment_age_groups', 'assessment_domains', 'assessment_goals',
            'assessment_items', 'assessment_score_options', 'consultations', 'required_assessments',
            'assessments', 'recommendations', 'reports', 'iep_plans', 'iep_goals',
        ]);
        Route::post('/{resource}', 'store')->whereIn('resource', [
            'assessment_tools', 'assessment_age_groups', 'assessment_domains', 'assessment_goals',
            'assessment_items', 'assessment_score_options', 'consultations', 'required_assessments',
            'assessments', 'recommendations', 'reports', 'iep_plans', 'iep_goals',
        ]);
        Route::get('/{resource}/{record}', 'show')
            ->whereIn('resource', [
                'assessment_tools', 'assessment_age_groups', 'assessment_domains', 'assessment_goals',
                'assessment_items', 'assessment_score_options', 'consultations', 'required_assessments',
                'assessments', 'recommendations', 'reports', 'iep_plans', 'iep_goals',
            ])->whereNumber('record');
        Route::patch('/{resource}/{record}', 'update')
            ->whereIn('resource', [
                'assessment_tools', 'assessment_age_groups', 'assessment_domains', 'assessment_goals',
                'assessment_items', 'assessment_score_options', 'consultations', 'required_assessments',
                'assessments', 'recommendations', 'reports', 'iep_plans', 'iep_goals',
            ])->whereNumber('record');
        Route::delete('/{resource}/{record}', 'destroy')
            ->whereIn('resource', [
                'assessment_tools', 'assessment_age_groups', 'assessment_domains', 'assessment_goals',
                'assessment_items', 'assessment_score_options', 'consultations', 'required_assessments',
                'assessments', 'recommendations', 'reports', 'iep_plans', 'iep_goals',
            ])->whereNumber('record');
    });
});

Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});

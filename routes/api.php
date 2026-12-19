<?php

use App\Http\Controllers\Api\Admin\ChildController;
use App\Http\Controllers\Api\Admin\GuardianController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\SpecializationController;
use App\Http\Controllers\Api\Admin\Milestone\DomainController as MilestoneDomainController;
use App\Http\Controllers\Api\Admin\Milestone\ItemController as MilestoneItemController;
use App\Http\Controllers\Api\Admin\RecommendationController;
use App\Http\Controllers\Api\Admin\AppointmentController;
use App\Http\Controllers\Api\Admin\AppointmentRequestController;
use App\Http\Controllers\Api\Admin\AssessmentController;
use App\Http\Controllers\Api\Admin\SpecialistController;
use App\Http\Controllers\Api\Admin\ActivityLogController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\ProfileController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\SignatureController;
use App\Http\Controllers\Api\Admin\ConsultationController;
use App\Http\Controllers\Api\Admin\BookingSettingsController;
use App\Http\Controllers\Api\Admin\ConsultantController;
use App\Http\Controllers\Api\Admin\ConsultationRequestController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\WorkingHoursController;
use App\Http\Controllers\Api\Admin\VisitorRequestController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\ParentAuthController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\Portal\MyAppointmentController;
use App\Http\Controllers\Api\Portal\MyAssessmentController;
use App\Http\Controllers\Api\Portal\MyReportController;
use App\Http\Controllers\Api\Portal\MyConsultationController;
use App\Http\Controllers\Api\Portal\MyChildController;
use App\Http\Controllers\Api\Portal\MyConsultationRequestController;
use App\Http\Controllers\Api\Portal\MyFinanceController;
use App\Http\Controllers\Api\Portal\MyProfileController;
use App\Http\Controllers\Api\Portal\MySupportMessageController;
use App\Http\Controllers\Api\Admin\SupportMessageController;
use App\Http\Controllers\Api\Public\VisitorRequestFormController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes — RESTful, no version prefix:  /api/{resource}[/{id}][/{action}]
|--------------------------------------------------------------------------
*/

// ---- Public ------------------------------------------------------------------
Route::post('/visitor-requests', [VisitorRequestFormController::class, 'store'])->middleware('throttle:5,1');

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
    // Parent portal: own children only
    Route::middleware('user.type:parent')->scopeBindings()->group(function () {
        Route::get('/children', [MyChildController::class, 'index']);
        Route::post('/children', [MyChildController::class, 'store']);
        Route::get('/children/{child}', [MyChildController::class, 'show'])->whereNumber('child');
        Route::patch('/children/{child}', [MyChildController::class, 'update'])->whereNumber('child');
        Route::post('/children/{child}/attachments', [MyChildController::class, 'storeAttachment'])->whereNumber('child');
        Route::get('/children/{child}/attachments/{attachment}', [MyChildController::class, 'downloadAttachment'])->whereNumber(['child', 'attachment']);
        Route::post('/children/{child}/consultation-requests', [MyConsultationRequestController::class, 'store'])->whereNumber('child');
        Route::get('/consultation-requests', [MyConsultationRequestController::class, 'index']);
        Route::get('/consultation-requests/{consultationRequest}', [MyConsultationRequestController::class, 'show'])->whereNumber('consultationRequest');
        Route::post('/consultation-requests/{consultationRequest}/appointment', [MyAppointmentController::class, 'book'])->whereNumber('consultationRequest');
        Route::post('/consultation-requests/{consultationRequest}/custom-time', [MyAppointmentController::class, 'customTime'])->whereNumber('consultationRequest');

        // Booking
        Route::get('/appointment-slots', [MyAppointmentController::class, 'slots']);
        Route::get('/appointments', [MyAppointmentController::class, 'index']);
        Route::get('/appointments/{appointment}', [MyAppointmentController::class, 'show'])->whereNumber('appointment');
        Route::patch('/appointments/{appointment}', [MyAppointmentController::class, 'reschedule'])->whereNumber('appointment');
        Route::post('/appointments/{appointment}/cancel', [MyAppointmentController::class, 'cancel'])->whereNumber('appointment');

        // Finished consultations and their results
        Route::get('/consultations', [MyConsultationController::class, 'index']);
        Route::get('/consultations/{appointment}', [MyConsultationController::class, 'show'])->whereNumber('appointment');

        // Milestone assessments and their results
        Route::get('/assessments', [MyAssessmentController::class, 'index']);
        Route::get('/assessments/{assessment}', [MyAssessmentController::class, 'show'])->whereNumber('assessment');

        // Approved case reports (the last approved copy of each)
        Route::get('/reports', [MyReportController::class, 'index']);
        Route::get('/reports/{report}', [MyReportController::class, 'show'])->whereNumber('report');

        // Finance: consultation fees due and paid
        Route::get('/finance', [MyFinanceController::class, 'index']);

        // Messages to the centre («تواصل معنا») and its replies
        Route::get('/support-messages', [MySupportMessageController::class, 'index']);
        Route::post('/support-messages', [MySupportMessageController::class, 'store'])->middleware('throttle:10,1');

        // The parent's own account
        Route::get('/profile', [MyProfileController::class, 'show']);
        Route::patch('/profile', [MyProfileController::class, 'update']);
        Route::put('/profile/password', [MyProfileController::class, 'password'])->middleware('throttle:6,1');
    });

    // Notifications (any signed-in user)
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id');
});

// ---- Admin -------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'active', 'user.type:employee'])->prefix('admin')->group(function () {
    // Dashboard home (each part follows the user's permissions)
    Route::get('/dashboard', DashboardController::class);

    // Activity log (read only)
    Route::get('/activity-log', [ActivityLogController::class, 'index'])->middleware('permission:activity_log.index');
    Route::get('/activity-log/users', [ActivityLogController::class, 'users'])->middleware('permission:activity_log.index');
    Route::get('/activity-log/{activityLog}', [ActivityLogController::class, 'show'])->whereNumber('activityLog')->middleware('permission:activity_log.index');

    // Parents' messages from the portal
    Route::get('/support-messages', [SupportMessageController::class, 'index'])->middleware('permission:support_messages.index');
    Route::get('/support-messages/counts', [SupportMessageController::class, 'counts'])->middleware('permission:support_messages.index');
    Route::get('/support-messages/parents', [SupportMessageController::class, 'parents'])->middleware('permission:support_messages.index');
    Route::get('/support-messages/{supportMessage}', [SupportMessageController::class, 'show'])->whereNumber('supportMessage')->middleware('permission:support_messages.show');
    Route::post('/support-messages/{supportMessage}/reply', [SupportMessageController::class, 'reply'])->whereNumber('supportMessage')->middleware('permission:support_messages.reply');
    Route::delete('/support-messages/{supportMessage}', [SupportMessageController::class, 'destroy'])->whereNumber('supportMessage')->middleware('permission:support_messages.delete');

    // Users
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.index');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create');
    Route::get('/users/{user}', [UserController::class, 'show'])->whereNumber('user')->middleware('permission:users.show');
    Route::patch('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->middleware('permission:users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->middleware('permission:users.delete');
    Route::get('/users/{user}/signature', [SignatureController::class, 'show'])->whereNumber('user')->middleware('permission:users.show');
    Route::post('/users/{user}/signature', [SignatureController::class, 'store'])->whereNumber('user')->middleware('permission:users.update');
    Route::delete('/users/{user}/signature', [SignatureController::class, 'destroy'])->whereNumber('user')->middleware('permission:users.update');

    // The signed-in employee's own profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1');

    // The signed-in employee's own signature (printed on reports)
    Route::get('/signature', [SignatureController::class, 'showMine']);
    Route::post('/signature', [SignatureController::class, 'storeMine']);
    Route::delete('/signature', [SignatureController::class, 'destroyMine']);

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

    // Guardians (parent accounts)
    Route::get('/guardians/options', [GuardianController::class, 'options']);
    Route::get('/guardians', [GuardianController::class, 'index'])->middleware('permission:guardians.index');
    Route::post('/guardians', [GuardianController::class, 'store'])->middleware('permission:guardians.create');
    Route::get('/guardians/{guardian}', [GuardianController::class, 'show'])->whereNumber('guardian')->middleware('permission:guardians.show');
    Route::patch('/guardians/{guardian}', [GuardianController::class, 'update'])->whereNumber('guardian')->middleware('permission:guardians.update');
    Route::delete('/guardians/{guardian}', [GuardianController::class, 'destroy'])->whereNumber('guardian')->middleware('permission:guardians.delete');

    // Consultation requests
    Route::get('/consultation-requests', [ConsultationRequestController::class, 'index'])->middleware('permission:consultation_requests.index');
    Route::get('/consultation-requests/{consultationRequest}', [ConsultationRequestController::class, 'show'])->whereNumber('consultationRequest')->middleware('permission:consultation_requests.show');
    Route::post('/consultation-requests/{consultationRequest}/review', [ConsultationRequestController::class, 'review'])->whereNumber('consultationRequest')->middleware('permission:consultation_requests.review');

    // Appointments
    Route::get('/consultants/options', [ConsultantController::class, 'options']);
    Route::get('/booking-settings', [BookingSettingsController::class, 'show']);
    Route::put('/booking-settings', [BookingSettingsController::class, 'update'])->middleware('permission:booking_settings.update');
    Route::get('/appointments', [AppointmentController::class, 'index'])->middleware('permission:appointments.index');
    Route::get('/appointments/slots', [AppointmentController::class, 'slots'])->middleware('permission:appointments.update|appointment_requests.schedule');
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->whereNumber('appointment')->middleware('permission:appointments.show');
    Route::post('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->whereNumber('appointment')->middleware('permission:appointments.update');
    Route::post('/appointments/{appointment}/postpone', [AppointmentController::class, 'postpone'])->whereNumber('appointment')->middleware('permission:appointments.update');
    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->whereNumber('appointment')->middleware('permission:appointments.update')->name('admin.appointments.cancel');
    Route::post('/appointments/{appointment}/missed', [AppointmentController::class, 'missed'])->whereNumber('appointment')->middleware('permission:appointments.update');
    Route::post('/appointments/{appointment}/payment', [AppointmentController::class, 'payment'])->whereNumber('appointment')->middleware('permission:appointments.payment');

    // Custom-time requests (scheduling also needs the working-hours permission)
    // Consultations: a consultant's own (no permission needed), or everyone's with consultations.view_all (read-only)
    Route::get('/consultations', [ConsultationController::class, 'index']);
    Route::get('/consultations/{appointment}', [ConsultationController::class, 'show'])->whereNumber('appointment');
    Route::post('/consultations/{appointment}/start', [ConsultationController::class, 'start'])->whereNumber('appointment');
    Route::patch('/consultations/{appointment}', [ConsultationController::class, 'update'])->whereNumber('appointment');
    Route::post('/consultations/{appointment}/finish', [ConsultationController::class, 'finish'])->whereNumber('appointment')->name('admin.consultations.finish');
    Route::post('/consultations/{appointment}/missed', [ConsultationController::class, 'missed'])->whereNumber('appointment');

    // Milestone assessments: a specialist's own (no permission needed), everyone's with assessments.view_all;
    // booking and changing the time with assessments.create / assessments.update.
    Route::get('/specialists/options', [SpecialistController::class, 'options']);
    Route::get('/assessments', [AssessmentController::class, 'index']);
    Route::get('/assessments/waiting', [AssessmentController::class, 'waiting'])->middleware('permission:assessments.create');
    Route::get('/assessments/slots', [AssessmentController::class, 'slots'])->middleware('permission:assessments.create|assessments.update');
    Route::post('/assessments', [AssessmentController::class, 'store'])->middleware('permission:assessments.create');
    Route::get('/assessments/{assessment}', [AssessmentController::class, 'show'])->whereNumber('assessment');
    Route::post('/assessments/{assessment}/reschedule', [AssessmentController::class, 'reschedule'])->whereNumber('assessment')->middleware('permission:assessments.update');
    Route::post('/assessments/{assessment}/postpone', [AssessmentController::class, 'postpone'])->whereNumber('assessment')->middleware('permission:assessments.update');
    Route::post('/assessments/{assessment}/cancel', [AssessmentController::class, 'cancel'])->whereNumber('assessment')->middleware('permission:assessments.update')->name('admin.assessments.cancel');
    Route::post('/assessments/{assessment}/transfer', [AssessmentController::class, 'transfer'])->whereNumber('assessment')->middleware('permission:assessments.update');
    Route::post('/assessments/{assessment}/missed', [AssessmentController::class, 'missed'])->whereNumber('assessment');
    Route::post('/assessments/{assessment}/start', [AssessmentController::class, 'start'])->whereNumber('assessment');
    Route::post('/assessments/{assessment}/resume', [AssessmentController::class, 'resume'])->whereNumber('assessment');
    Route::get('/assessments/{assessment}/form', [AssessmentController::class, 'form'])->whereNumber('assessment');
    Route::put('/assessments/{assessment}/answers', [AssessmentController::class, 'answers'])->whereNumber('assessment');
    Route::post('/assessments/{assessment}/finish', [AssessmentController::class, 'finish'])->whereNumber('assessment');
    Route::get('/assessments/{assessment}/result', [AssessmentController::class, 'result'])->whereNumber('assessment');

    // Case reports: pick a child and what to cover, type on the pages, approve (sends it to the parent)
    Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports.index');
    Route::get('/reports/authors', [ReportController::class, 'authors'])->middleware('permission:reports.index');
    Route::get('/reports/children', [ReportController::class, 'children'])->middleware('permission:reports.create');
    Route::get('/reports/children/{child}/sources', [ReportController::class, 'sources'])->whereNumber('child')->middleware('permission:reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('permission:reports.create');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->whereNumber('report')->middleware('permission:reports.show');
    Route::put('/reports/{report}', [ReportController::class, 'update'])->whereNumber('report')->middleware('permission:reports.update');
    Route::post('/reports/{report}/finalize', [ReportController::class, 'finalize'])->whereNumber('report')->middleware('permission:reports.finalize');
    Route::post('/reports/{report}/unlock', [ReportController::class, 'unlock'])->whereNumber('report')->middleware('permission:reports.finalize');
    Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->whereNumber('report')->middleware('permission:reports.delete');

    Route::get('/appointment-requests', [AppointmentRequestController::class, 'index'])->middleware('permission:appointment_requests.index');
    Route::get('/appointment-requests/{appointmentRequest}', [AppointmentRequestController::class, 'show'])->whereNumber('appointmentRequest')->middleware('permission:appointment_requests.show');
    Route::post('/appointment-requests/{appointmentRequest}/schedule', [AppointmentRequestController::class, 'schedule'])->whereNumber('appointmentRequest')
        ->middleware(['permission:appointment_requests.schedule', 'permission:working_hours.update'])->name('admin.appointment-requests.schedule');

    // Working hours of consultants
    Route::get('/working-hours', [WorkingHoursController::class, 'index'])->middleware('permission:working_hours.index');
    Route::get('/working-hours/{consultant}', [WorkingHoursController::class, 'show'])->whereNumber('consultant')->middleware('permission:working_hours.show');
    Route::put('/working-hours/{consultant}', [WorkingHoursController::class, 'update'])->whereNumber('consultant')->middleware('permission:working_hours.update');
    Route::post('/working-hours/{consultant}/days-off', [WorkingHoursController::class, 'storeDayOff'])->whereNumber('consultant')->middleware('permission:working_hours.update');
    Route::delete('/working-hours/{consultant}/days-off/{dayOff}', [WorkingHoursController::class, 'destroyDayOff'])->whereNumber(['consultant', 'dayOff'])->middleware('permission:working_hours.update');

    // Recommendation bank
    Route::get('/recommendations/options', [RecommendationController::class, 'options']);
    Route::get('/recommendations', [RecommendationController::class, 'index'])->middleware('permission:recommendations.index');
    Route::post('/recommendations', [RecommendationController::class, 'store'])->middleware('permission:recommendations.create');
    Route::get('/recommendations/{recommendation}', [RecommendationController::class, 'show'])->whereNumber('recommendation')->middleware('permission:recommendations.show');
    Route::patch('/recommendations/{recommendation}', [RecommendationController::class, 'update'])->whereNumber('recommendation')->middleware('permission:recommendations.update');
    Route::delete('/recommendations/{recommendation}', [RecommendationController::class, 'destroy'])->whereNumber('recommendation')->middleware('permission:recommendations.delete');

    // Milestone bank: levels (fixed), domains, milestones
    Route::prefix('milestone')->group(function () {
        Route::get('/levels', [MilestoneItemController::class, 'levels'])->middleware('permission:milestone_bank.index');
        Route::get('/domains', [MilestoneDomainController::class, 'index'])->middleware('permission:milestone_bank.index');
        Route::post('/domains', [MilestoneDomainController::class, 'store'])->middleware('permission:milestone_bank.create');
        Route::patch('/domains/{domain}', [MilestoneDomainController::class, 'update'])->whereNumber('domain')->middleware('permission:milestone_bank.update');
        Route::delete('/domains/{domain}', [MilestoneDomainController::class, 'destroy'])->whereNumber('domain')->middleware('permission:milestone_bank.delete');
        Route::get('/items', [MilestoneItemController::class, 'index'])->middleware('permission:milestone_bank.index');
        Route::post('/items', [MilestoneItemController::class, 'store'])->middleware('permission:milestone_bank.create');
        Route::get('/items/{item}', [MilestoneItemController::class, 'show'])->whereNumber('item')->middleware('permission:milestone_bank.show');
        Route::patch('/items/{item}', [MilestoneItemController::class, 'update'])->whereNumber('item')->middleware('permission:milestone_bank.update');
        Route::delete('/items/{item}', [MilestoneItemController::class, 'destroy'])->whereNumber('item')->middleware('permission:milestone_bank.delete');
    });

    // Visitor requests (طلبات التقييم)
    Route::get('/visitor-requests', [VisitorRequestController::class, 'index'])->middleware('permission:visitor_requests.index');
    Route::get('/visitor-requests/{visitorRequest}', [VisitorRequestController::class, 'show'])->whereNumber('visitorRequest')->middleware('permission:visitor_requests.show');
    Route::patch('/visitor-requests/{visitorRequest}/contact', [VisitorRequestController::class, 'contact'])->whereNumber('visitorRequest')->middleware('permission:visitor_requests.update');
    Route::delete('/visitor-requests/{visitorRequest}', [VisitorRequestController::class, 'destroy'])->whereNumber('visitorRequest')->middleware('permission:visitor_requests.delete');

    // Children and their attachments
    Route::get('/children', [ChildController::class, 'index'])->middleware('permission:children.index');
    Route::post('/children', [ChildController::class, 'store'])->middleware('permission:children.create');
    Route::get('/children/{child}', [ChildController::class, 'show'])->whereNumber('child')->middleware('permission:children.show');
    Route::patch('/children/{child}', [ChildController::class, 'update'])->whereNumber('child')->middleware('permission:children.update');
    Route::delete('/children/{child}', [ChildController::class, 'destroy'])->whereNumber('child')->middleware('permission:children.delete');
    Route::scopeBindings()->group(function () {
        Route::post('/children/{child}/attachments', [ChildController::class, 'storeAttachment'])->whereNumber('child')->middleware('permission:children.update');
        Route::get('/children/{child}/attachments/{attachment}', [ChildController::class, 'downloadAttachment'])->whereNumber(['child', 'attachment'])->middleware('permission:children.show');
        Route::delete('/children/{child}/attachments/{attachment}', [ChildController::class, 'destroyAttachment'])->whereNumber(['child', 'attachment'])->middleware('permission:children.update');
    });
});

Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});

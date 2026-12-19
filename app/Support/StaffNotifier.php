<?php

namespace App\Support;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\ConsultationRequest;
use App\Models\Role;
use App\Models\SupportMessage;
use App\Models\User;
use App\Models\VisitorRequest;
use App\Notifications\StaffAlert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Throwable;

/**
 * Tells staff in the dashboard when something needs them: whoever holds the permission that acts on it (directly or
 * through a role), plus anyone named (e.g. the appointment's consultant). Active employees only; never the person
 * who did it. A failure here never breaks the action that caused it.
 */
class StaffNotifier
{
    public static function consultationRequest(ConsultationRequest $request): void
    {
        $request->loadMissing(['child.guardian:id,name', 'guardian:id,name']);
        self::send('consultation_requests.review', new StaffAlert('consultation_request_submitted', [
            'reference' => $request->reference,
            'child_name' => $request->child?->fullName(),
            'parent_name' => $request->guardian?->name,
        ], ['name' => 'admin-consultation-requests', 'query' => ['open' => $request->id]]));
    }

    public static function appointmentRequest(AppointmentRequest $custom): void
    {
        $custom->loadMissing(['child.guardian:id,name', 'guardian:id,name']);
        self::send('appointment_requests.schedule', new StaffAlert('appointment_request_submitted', [
            'reference' => $custom->reference,
            'child_name' => $custom->child?->fullName(),
            'parent_name' => $custom->guardian?->name,
        ], ['name' => 'admin-appointment-requests', 'query' => ['open' => $custom->id]]));
    }

    public static function supportMessage(SupportMessage $message): void
    {
        $message->loadMissing('parent:id,name');
        self::send('support_messages.reply', new StaffAlert('support_message_received', [
            'reference' => $message->reference,
            'subject' => $message->subject,
            'parent_name' => $message->parent?->name,
        ], ['name' => 'admin-support-messages', 'query' => ['open' => $message->id]]));
    }

    public static function visitorRequest(VisitorRequest $request): void
    {
        self::send('visitor_requests.index', new StaffAlert('visitor_request_received', [
            'reference' => $request->reference,
            'visitor_name' => $request->visitor_name,
            'child_name' => $request->child_name,
        ], ['name' => 'admin-visitor-requests', 'query' => ['open' => $request->id]]));
    }

    /** $kind: cancelled | rescheduled (by the parent from the portal). */
    public static function appointmentChangedByParent(Appointment $appointment, string $kind): void
    {
        $appointment->loadMissing(['child.guardian:id,name', 'guardian:id,name']);
        $start = $appointment->localStart();
        self::send('appointments.update', new StaffAlert("appointment_{$kind}_by_parent", [
            'reference' => $appointment->reference,
            'child_name' => $appointment->child?->fullName(),
            'parent_name' => $appointment->guardian?->name,
            'date' => $start->toDateString(),
            'time' => $start->format('H:i'),
        ], ['name' => 'admin-appointments', 'query' => ['open' => $appointment->id]]), [$appointment->consultant_id]);
    }

    /** @param  list<int|null>  $alsoUserIds */
    private static function send(string $permission, StaffAlert $alert, array $alsoUserIds = []): void
    {
        try {
            $also = array_values(array_filter($alsoUserIds));
            $users = User::query()
                ->where('type', UserType::Employee->value)
                ->where('status', UserStatus::Active->value)
                ->where(fn (Builder $q) => $q
                    ->whereHas('roles', fn (Builder $r) => $r->where('name', Role::SUPER_ADMIN))
                    ->when(Permission::where('name', $permission)->exists(), fn (Builder $o) => $o->orWhere(fn (Builder $p) => $p->permission($permission)))
                    ->when($also, fn (Builder $o) => $o->orWhereIn('id', $also)))
                ->when(auth()->id(), fn (Builder $q, $me) => $q->whereKeyNot($me))
                ->get();

            Notification::send($users, $alert);
        } catch (Throwable $e) {
            report($e);
        }
    }
}

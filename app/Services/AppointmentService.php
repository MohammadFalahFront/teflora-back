<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ConsultationRequestStatus;
use App\Exceptions\BookingException;
use App\Exceptions\ScheduleException;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\ConsultationRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AppointmentNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Support\StaffNotifier;

/**
 * Appointments: the parent books a free slot of an accepted request (the consultant is picked for
 * them), may move or cancel it up to 24 hours before; staff move, postpone, cancel (with a reason),
 * mark no-shows and record payment at the center. The parent is told of every change.
 *
 * @extends BaseService<Appointment>
 */
class AppointmentService extends BaseService
{
    protected string $model = Appointment::class;

    protected array $with = [
        'child.guardian:id,name', 'guardian:id,name,email,phone', 'consultant:id,name',
        'consultationRequest:id,reference', 'paidBy:id,name', 'statusChangedBy:id,name',
    ];

    protected array $filterable = ['status', 'consultant_id'];

    protected string $orderBy = 'starts_at';

    protected string $orderDirection = 'asc';

    public function __construct(private readonly SlotService $slots) {}

    /** date_from / date_to: the appointment's day in the center's time zone. */
    protected function applyCustomFilters(Builder $query, array $params): void
    {
        if (! empty($params['date_from'])) {
            $query->where('starts_at', '>=', CarbonImmutable::parse($params['date_from'], $this->slots->tz())->startOfDay()->utc());
        }
        if (! empty($params['date_to'])) {
            $query->where('starts_at', '<=', CarbonImmutable::parse($params['date_to'], $this->slots->tz())->endOfDay()->utc());
        }
    }

    /** Every word must match the reference, the child's first name or file number, or the guardian's name or phone. */
    protected function applySearch(Builder $query, ?string $term): void
    {
        foreach (preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('reference', 'like', $like)
                ->orWhereHas('child', fn (Builder $c) => $c->withTrashed()->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('file_no', 'like', $like)))
                ->orWhereHas('guardian', fn (Builder $g) => $g->withTrashed()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))));
        }
    }

    public function show(Model $model): Model
    {
        return $model->load([...$this->with, 'consultation']);
    }

    // ---- Parent ---------------------------------------------------------------

    /** The parent's appointments, newest first. */
    public function forGuardian(User $parent): Collection
    {
        return Appointment::query()->with([...$this->with, 'consultation'])->where('guardian_id', $parent->id)->latest('starts_at')->get();
    }

    public function ensureOwnedBy(Appointment $appointment, User $parent): void
    {
        if ($appointment->guardian_id !== $parent->id) {
            throw (new ModelNotFoundException)->setModel(Appointment::class, [$appointment->id]);
        }
    }

    /** The parent books a free slot for an accepted request. */
    public function book(ConsultationRequest $request, CarbonImmutable $startLocal, User $parent): Appointment
    {
        $appointment = DB::transaction(function () use ($request, $startLocal, $parent) {
            $request = ConsultationRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($request->status !== ConsultationRequestStatus::Accepted) {
                throw BookingException::notBookable($request->status->value);
            }

            $consultantId = $this->lockedPick($startLocal);
            $appointment = $this->createFor($request, $consultantId, $startLocal, $parent);

            // A custom-time request is no longer needed once the parent found a slot.
            AppointmentRequest::where('consultation_request_id', $request->id)->where('status', AppointmentRequest::PENDING)
                ->update(['status' => AppointmentRequest::CLOSED, 'appointment_id' => $appointment->id, 'handled_at' => now()]);

            return $appointment;
        });

        return $this->notify($appointment, 'booked');
    }

    /** The parent moves the appointment to another free slot (24 hours before at the latest; any time once postponed). */
    public function rescheduleByParent(Appointment $appointment, CarbonImmutable $startLocal): Appointment
    {
        $appointment = DB::transaction(function () use ($appointment, $startLocal) {
            $appointment = $this->locked($appointment);
            $this->ensureParentMayChange($appointment);

            $consultantId = $this->lockedPick($startLocal, $appointment->consultant_id, $appointment->id);
            $this->moveTo($appointment, $consultantId, $startLocal, null, null);

            return $appointment;
        });
        $appointment = $this->notify($appointment, 'rescheduled');
        StaffNotifier::appointmentChangedByParent($appointment, 'rescheduled');

        return $appointment;
    }

    /** The parent cancels (24 hours before at the latest); the request goes back to "accepted" so they can book again. */
    public function cancelByParent(Appointment $appointment, User $parent): Appointment
    {
        $appointment = DB::transaction(function () use ($appointment, $parent) {
            $appointment = $this->locked($appointment);
            $this->ensureParentMayChange($appointment);

            return $this->close($appointment, AppointmentStatus::Cancelled, null, $parent);
        });
        $appointment = $this->notify($appointment, 'cancelled');
        StaffNotifier::appointmentChangedByParent($appointment, 'cancelled');

        return $appointment;
    }

    // ---- Staff ----------------------------------------------------------------

    /** Staff move an appointment (or set a time for a postponed one), optionally to another consultant. */
    public function reschedule(Appointment $appointment, CarbonImmutable $startLocal, ?int $consultantId, User $actor): Appointment
    {
        $appointment = DB::transaction(function () use ($appointment, $startLocal, $consultantId, $actor) {
            $appointment = $this->locked($appointment);
            $this->ensureStatus($appointment, [AppointmentStatus::Scheduled, AppointmentStatus::Postponed]);

            $consultantId ??= $appointment->consultant_id;
            $this->ensureStaffSlot($consultantId, $startLocal, $appointment->id);
            $this->moveTo($appointment, $consultantId, $startLocal, $actor, null);

            return $appointment;
        });

        return $this->notify($appointment, 'rescheduled');
    }

    /** Postponed: the time is freed and the parent (or staff) picks a new one later. */
    public function postpone(Appointment $appointment, ?string $reason, User $actor): Appointment
    {
        $appointment = DB::transaction(function () use ($appointment, $reason, $actor) {
            $appointment = $this->locked($appointment);
            $this->ensureStatus($appointment, [AppointmentStatus::Scheduled]);
            $appointment->update([
                'status' => AppointmentStatus::Postponed,
                'status_reason' => $reason,
                'status_changed_by' => $actor->id,
                'status_changed_at' => now(),
            ]);

            return $appointment;
        });

        return $this->notify($appointment, 'postponed');
    }

    /** Cancelled by the center with a reason; the parent may book again. */
    public function cancel(Appointment $appointment, string $reason, User $actor): Appointment
    {
        $appointment = DB::transaction(function () use ($appointment, $reason, $actor) {
            $appointment = $this->locked($appointment);
            $this->ensureStatus($appointment, [AppointmentStatus::Scheduled, AppointmentStatus::Postponed]);

            return $this->close($appointment, AppointmentStatus::Cancelled, $reason, $actor);
        });

        return $this->notify($appointment, 'cancelled');
    }

    /** The family did not come. Only after the start time; the parent may book again. */
    public function markMissed(Appointment $appointment, ?string $note, User $actor): Appointment
    {
        $appointment = DB::transaction(function () use ($appointment, $note, $actor) {
            $appointment = $this->locked($appointment);
            $this->ensureStatus($appointment, [AppointmentStatus::Scheduled]);
            if ($appointment->starts_at->isFuture()) {
                throw BookingException::notStartedYet();
            }

            return $this->close($appointment, AppointmentStatus::Missed, $note, $actor);
        });

        return $this->notify($appointment, 'missed');
    }

    /** Paid at the center (cash or card); null undoes a mistaken mark. */
    /** Records or undoes a payment; $feeGiven sets the amount too (null = no fee). */
    public function setPayment(Appointment $appointment, ?string $method, User $actor, mixed $fee = null, bool $feeGiven = false): Appointment
    {
        if ($appointment->status === AppointmentStatus::Cancelled) {
            throw BookingException::wrongStatus($appointment->status->value);
        }

        $changes = $method
            ? ['payment_method' => $method, 'paid_at' => now(), 'paid_by' => $actor->id]
            : ['payment_method' => null, 'paid_at' => null, 'paid_by' => null];
        if ($feeGiven) {
            $changes['fee'] = $fee === null ? null : round((float) $fee, 2);
            $changes['currency'] = $appointment->currency ?: Setting::get('booking.currency', 'JOD');
        }
        $appointment->update($changes);

        return $this->show($appointment->refresh());
    }

    /** Staff schedule a parent's custom-time request with a consultant and time of their choice. */
    public function scheduleCustom(AppointmentRequest $custom, int $consultantId, CarbonImmutable $startLocal, User $actor): Appointment
    {
        $appointment = DB::transaction(function () use ($custom, $consultantId, $startLocal, $actor) {
            $custom = AppointmentRequest::whereKey($custom->id)->lockForUpdate()->firstOrFail();
            if ($custom->status !== AppointmentRequest::PENDING) {
                throw BookingException::customRequestHandled($custom->status);
            }
            $request = ConsultationRequest::whereKey($custom->consultation_request_id)->lockForUpdate()->firstOrFail();
            if ($request->status !== ConsultationRequestStatus::Accepted) {
                throw BookingException::notBookable($request->status->value);
            }

            $this->ensureStaffSlot($consultantId, $startLocal, null);
            $appointment = $this->createFor($request, $consultantId, $startLocal, $actor);
            $custom->update([
                'status' => AppointmentRequest::SCHEDULED,
                'appointment_id' => $appointment->id,
                'handled_by' => $actor->id,
                'handled_at' => now(),
            ]);

            return $appointment;
        });

        return $this->notify($appointment, 'booked');
    }

    /** Appointments within the reminder window that were not reminded yet. Returns how many were sent. */
    public function sendReminders(): int
    {
        $due = Appointment::query()
            ->where('status', AppointmentStatus::Scheduled)
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours((int) config('booking.reminder_hours'))])
            ->get();

        foreach ($due as $appointment) {
            $appointment->update(['reminder_sent_at' => now()]);
            $this->notify($appointment, 'reminder');
        }

        return $due->count();
    }

    // ---- Internals ------------------------------------------------------------

    private function locked(Appointment $appointment): Appointment
    {
        return Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
    }

    /** Serialises bookings so two parents cannot take the last consultant at the same time. */
    private function lockedPick(CarbonImmutable $startLocal, ?int $prefer = null, ?int $ignore = null): int
    {
        if ($startLocal->format('i') % $this->slots->step() !== 0) {
            throw BookingException::slotUnavailable();
        }
        // Lock the consultants' rows so concurrent bookings of the same time queue up here.
        User::where('is_consultant', true)->lockForUpdate()->get(['id']);

        return $this->slots->pickConsultant($startLocal, $prefer, $ignore) ?? throw BookingException::slotUnavailable();
    }

    private function ensureStaffSlot(int $consultantId, CarbonImmutable $startLocal, ?int $ignore): void
    {
        $consultant = User::find($consultantId);
        if (! $consultant || ! $consultant->is_consultant) {
            throw ScheduleException::notConsultant();
        }
        if ($startLocal->isPast()) {
            throw BookingException::pastTime();
        }
        User::whereKey($consultantId)->lockForUpdate()->first();
        if (! $this->slots->consultantIsFree($consultantId, $startLocal, $ignore)) {
            throw BookingException::slotUnavailable();
        }
    }

    private function ensureParentMayChange(Appointment $appointment): void
    {
        if ($appointment->status === AppointmentStatus::Postponed) {
            return;
        }
        $this->ensureStatus($appointment, [AppointmentStatus::Scheduled]);
        $hours = (int) config('booking.parent_change_hours');
        if ($appointment->starts_at->lt(now()->addHours($hours))) {
            throw BookingException::tooLateToChange($hours);
        }
    }

    /** @param  list<AppointmentStatus>  $allowed */
    private function ensureStatus(Appointment $appointment, array $allowed): void
    {
        if (! in_array($appointment->status, $allowed, true)) {
            throw BookingException::wrongStatus($appointment->status->value);
        }
    }

    private function createFor(ConsultationRequest $request, int $consultantId, CarbonImmutable $startLocal, User $actor): Appointment
    {
        $start = $startLocal->utc();
        $appointment = Appointment::create([
            'consultation_request_id' => $request->id,
            'child_id' => $request->child_id,
            'guardian_id' => $request->guardian_id,
            'consultant_id' => $consultantId,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($this->slots->step()),
            'status' => AppointmentStatus::Scheduled,
            'fee' => Setting::get('booking.consultation_fee'),
            'currency' => Setting::get('booking.currency', 'JOD'),
            'booked_by' => $actor->id,
        ]);
        $appointment->update(['reference' => sprintf('A-%05d', $appointment->id)]);
        $request->update(['status' => ConsultationRequestStatus::Booked]);

        return $appointment;
    }

    private function moveTo(Appointment $appointment, int $consultantId, CarbonImmutable $startLocal, ?User $actor, ?string $reason): void
    {
        $start = $startLocal->utc();
        $appointment->update([
            'consultant_id' => $consultantId,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($this->slots->step()),
            'status' => AppointmentStatus::Scheduled,
            'reschedule_count' => $appointment->reschedule_count + 1,
            'reminder_sent_at' => null,
            'status_reason' => $reason,
            'status_changed_by' => $actor?->id ?? $appointment->guardian_id,
            'status_changed_at' => now(),
        ]);
    }

    /** Cancelled or missed: the request returns to "accepted" so the parent can book again. */
    private function close(Appointment $appointment, AppointmentStatus $status, ?string $reason, User $actor): Appointment
    {
        $appointment->update([
            'status' => $status,
            'status_reason' => $reason,
            'status_changed_by' => $actor->id,
            'status_changed_at' => now(),
        ]);
        ConsultationRequest::whereKey($appointment->consultation_request_id)
            ->where('status', ConsultationRequestStatus::Booked)
            ->update(['status' => ConsultationRequestStatus::Accepted]);

        return $appointment;
    }

    /** The change stands even if the email cannot be sent; the failure goes to the log. */
    private function notify(Appointment $appointment, string $kind): Appointment
    {
        $appointment = $this->show($appointment->refresh());
        try {
            $appointment->guardian?->notify(new AppointmentNotification($appointment, $kind));
        } catch (Throwable $e) {
            report($e);
        }

        return $appointment;
    }
}

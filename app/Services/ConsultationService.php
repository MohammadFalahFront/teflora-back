<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ConsultationRequestStatus;
use App\Exceptions\ConsultationException;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\ConsultationRequest;
use App\Models\User;
use App\Notifications\ConsultationCompletedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Consultations are appointments seen from the consultant's side. A consultant sees and conducts only
 * their own; someone with "consultations.view_all" sees everyone's, read-only. The consultant opens the
 * consultation (from 30 minutes before its time), writes the result in four parts (saved as a draft as
 * often as needed), then finishes it, deciding whether the child needs a Milestone assessment. Finishing
 * closes the consultation request and tells the parent; the consultant may still correct the result later.
 *
 * @extends BaseService<Appointment>
 */
class ConsultationService extends BaseService
{
    public const VIEW_ALL = 'consultations.view_all';

    protected string $model = Appointment::class;

    protected array $with = ['child.guardian:id,name', 'guardian:id,name,email,phone', 'consultant:id,name', 'consultationRequest:id,reference', 'consultation'];

    protected array $filterable = ['status', 'consultant_id'];

    protected string $orderBy = 'starts_at';

    protected string $orderDirection = 'asc';

    public function __construct(private readonly AppointmentService $appointments) {}

    public function canViewAll(User $user): bool
    {
        return $user->can(self::VIEW_ALL);
    }

    /** The list a user may see: everyone's with "view all", otherwise a consultant's own. */
    public function listFor(User $user, array $params): LengthAwarePaginator
    {
        if (! $this->canViewAll($user)) {
            if (! $user->is_consultant) {
                throw ConsultationException::noAccess();
            }
            $params['consultant_id'] = $user->id;
        }

        return $this->paginate($params);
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

    /** date_from / date_to: the appointment's day in the center's time zone. */
    protected function applyCustomFilters(Builder $query, array $params): void
    {
        $tz = config('booking.timezone');
        if (! empty($params['date_from'])) {
            $query->where('starts_at', '>=', CarbonImmutable::parse($params['date_from'], $tz)->startOfDay()->utc());
        }
        if (! empty($params['date_to'])) {
            $query->where('starts_at', '<=', CarbonImmutable::parse($params['date_to'], $tz)->endOfDay()->utc());
        }
    }

    public function ensureCanView(Appointment $appointment, User $user): void
    {
        if ($this->canViewAll($user)) {
            return;
        }
        if (! $user->is_consultant) {
            throw ConsultationException::noAccess();
        }
        if ($appointment->consultant_id !== $user->id) {
            throw ConsultationException::notYours();
        }
    }

    /** Everything the consultant needs on one page: the request, the child with files, and earlier consultations. */
    public function details(Appointment $appointment): array
    {
        $appointment->load([...$this->with, 'paidBy:id,name', 'statusChangedBy:id,name']);
        $request = ConsultationRequest::with(['reviewer:id,name'])->find($appointment->consultation_request_id);
        $child = $appointment->child?->load(['guardian:id,name,email,phone', 'attachments.uploader:id,name'])->loadCount('attachments');
        $history = Appointment::query()
            ->with(['consultant:id,name', 'consultation'])
            ->where('child_id', $appointment->child_id)
            ->whereKeyNot($appointment->id)
            ->where('status', AppointmentStatus::Completed)
            ->latest('starts_at')
            ->get();

        return compact('appointment', 'request', 'child', 'history');
    }

    /** What the user may do with this consultation now (the page shows its buttons from this). */
    public function abilities(Appointment $appointment, User $user): array
    {
        $own = $user->is_consultant && $appointment->consultant_id === $user->id;
        $status = $appointment->status;

        return [
            'start' => $own && $status === AppointmentStatus::Scheduled,
            'edit' => $own && in_array($status, [AppointmentStatus::InProgress, AppointmentStatus::Completed], true),
            'finish' => $own && $status === AppointmentStatus::InProgress,
            'missed' => $own && $status === AppointmentStatus::Scheduled && $appointment->starts_at->isPast(),
            'start_from' => $status === AppointmentStatus::Scheduled
                ? $appointment->starts_at->subMinutes((int) config('booking.start_early_minutes'))->toIso8601String() : null,
            // early / late / on_time: it may start any time, but the page warns when it is off its time.
            'timing' => $status === AppointmentStatus::Scheduled ? $this->timing($appointment) : null,
        ];
    }

    /** The consultant opens the consultation (at any time): the appointment becomes "in progress". */
    public function start(Appointment $appointment, User $consultant): Appointment
    {
        DB::transaction(function () use ($appointment, $consultant) {
            $appointment = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $this->ensureConductor($appointment, $consultant);
            if ($appointment->status !== AppointmentStatus::Scheduled) {
                throw ConsultationException::wrongStatus($appointment->status->value);
            }

            Consultation::create([
                'appointment_id' => $appointment->id,
                'child_id' => $appointment->child_id,
                'consultant_id' => $consultant->id,
                'started_at' => now(),
            ]);
            $appointment->update(['status' => AppointmentStatus::InProgress, 'status_changed_by' => $consultant->id, 'status_changed_at' => now()]);
        });

        return $appointment->refresh();
    }

    /** Saves the result as it is written (a draft while in progress; a correction once finished). */
    public function saveResult(Appointment $appointment, array $data, User $consultant): Appointment
    {
        DB::transaction(function () use ($appointment, $data, $consultant) {
            $consultation = $this->editable($appointment, $consultant);
            if ($consultation->isFinished() && array_key_exists('needs_assessment', $data) && $data['needs_assessment'] === null) {
                unset($data['needs_assessment']); // the decision made when finishing cannot be cleared
            }
            $consultation->fill($this->clean($data));
            if ($consultation->isFinished() && ! $consultation->hasResult()) {
                throw ConsultationException::emptyResult();
            }
            $consultation->save();
        });

        return $appointment->refresh();
    }

    /** Finishes the consultation: the result goes to the parent and the request is closed. */
    public function finish(Appointment $appointment, array $data, User $consultant): Appointment
    {
        DB::transaction(function () use ($appointment, $data, $consultant) {
            $appointment = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $consultation = $this->editable($appointment, $consultant);
            if ($appointment->status !== AppointmentStatus::InProgress) {
                throw ConsultationException::wrongStatus($appointment->status->value);
            }

            $consultation->fill($this->clean($data));
            if (! $consultation->hasResult()) {
                throw ConsultationException::emptyResult();
            }
            $consultation->finished_at = now();
            $consultation->save();

            $appointment->update(['status' => AppointmentStatus::Completed, 'status_changed_by' => $consultant->id, 'status_changed_at' => now()]);
            ConsultationRequest::whereKey($appointment->consultation_request_id)->update(['status' => ConsultationRequestStatus::Closed]);
        });

        $appointment = $appointment->refresh()->load(['child.guardian:id,name', 'consultation']);
        try {
            $appointment->guardian?->notify(new ConsultationCompletedNotification($appointment));
        } catch (Throwable $e) {
            report($e);
        }

        return $appointment;
    }

    /** The consultant records that the family did not come (only after the start time). */
    public function markMissed(Appointment $appointment, ?string $note, User $consultant): Appointment
    {
        $this->ensureConductor($appointment, $consultant);

        return $this->appointments->markMissed($appointment, $note, $consultant);
    }

    // ---- Parent ---------------------------------------------------------------

    /** The parent's finished consultations with their results, newest first. */
    public function finishedFor(User $parent): Collection
    {
        return Appointment::query()
            ->with(['child.guardian:id,name', 'consultant:id,name', 'consultationRequest:id,reference', 'consultation'])
            ->where('guardian_id', $parent->id)
            ->where('status', AppointmentStatus::Completed)
            ->latest('starts_at')
            ->get();
    }

    public function finishedOf(Appointment $appointment, User $parent): Appointment
    {
        $this->appointments->ensureOwnedBy($appointment, $parent);
        if ($appointment->status !== AppointmentStatus::Completed) {
            throw (new ModelNotFoundException)->setModel(Appointment::class, [$appointment->id]);
        }

        return $appointment->load(['child.guardian:id,name', 'consultant:id,name', 'consultationRequest:id,reference', 'consultation']);
    }

    // ---- Internals ------------------------------------------------------------

    /** early: before the start window opens; late: after the appointment's end; otherwise on_time. */
    private function timing(Appointment $appointment): string
    {
        return match (true) {
            now()->lt($appointment->starts_at->subMinutes((int) config('booking.start_early_minutes'))) => 'early',
            now()->gt($appointment->ends_at) => 'late',
            default => 'on_time',
        };
    }

    private function ensureConductor(Appointment $appointment, User $user): void
    {
        if (! $user->is_consultant || $appointment->consultant_id !== $user->id) {
            throw ConsultationException::notYours();
        }
    }

    private function editable(Appointment $appointment, User $consultant): Consultation
    {
        $this->ensureConductor($appointment, $consultant);
        $consultation = Consultation::where('appointment_id', $appointment->id)->lockForUpdate()->first();
        if (! $consultation || ! in_array($appointment->status, [AppointmentStatus::InProgress, AppointmentStatus::Completed], true)) {
            throw ConsultationException::wrongStatus($appointment->status->value);
        }

        return $consultation;
    }

    /** Trims the text and drops empty home-recommendation lines. */
    private function clean(array $data): array
    {
        foreach (['health', 'consultant_recommendations', 'notes', 'assessment_note'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = filled($data[$key]) ? trim($data[$key]) : null;
            }
        }
        if (array_key_exists('home_recommendations', $data)) {
            $lines = collect($data['home_recommendations'] ?? [])->map(fn ($line) => trim((string) $line))->filter()->values()->all();
            $data['home_recommendations'] = $lines ?: null;
        }

        return $data;
    }
}

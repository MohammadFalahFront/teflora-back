<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\AssessmentStatus;
use App\Models\Appointment;
use App\Models\Assessment;
use App\Models\Child;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * «المالية» in the parent portal: what the parent owes and what they paid. The charges are consultation and
 * Milestone assessment fees (copied on booking), paid at the centre. A charge is
 *  - paid: payment recorded (any status but cancelled);
 *  - due («عليه»): unpaid, with a fee, and it took place or the child missed it;
 *  - upcoming: unpaid, with a fee, still to happen (scheduled or postponed);
 *  - cancelled ones and those without a fee are not charges and are left out.
 */
class ParentFinanceService
{
    private const UPCOMING_APPOINTMENT = [AppointmentStatus::Scheduled, AppointmentStatus::Postponed];

    private const UPCOMING_ASSESSMENT = [AssessmentStatus::Scheduled, AssessmentStatus::Postponed];

    public function summary(User $parent, ?int $childId = null): array
    {
        if ($childId !== null && ! Child::where('id', $childId)->where('guardian_id', $parent->id)->exists()) {
            throw ValidationException::withMessages(['child_id' => __('validation.exists', ['attribute' => 'child_id'])]);
        }

        return $this->build(
            Appointment::query()->where('guardian_id', $parent->id)->when($childId, fn ($q) => $q->where('child_id', $childId)),
            Assessment::query()->where('guardian_id', $parent->id)->when($childId, fn ($q) => $q->where('child_id', $childId)),
        );
    }

    /** The same summary for one child, for the dashboard's child profile. */
    public function forChild(Child $child): array
    {
        return $this->build(Appointment::query()->where('child_id', $child->id), Assessment::query()->where('child_id', $child->id));
    }

    private function build($appointments, $assessments): array
    {
        $appointments = $appointments
            ->with(['child:id,first_name,guardian_id', 'consultant:id,name'])
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->where('fee', '>', 0)
            ->get();
        $assessments = $assessments
            ->with(['child:id,first_name,guardian_id', 'specialist:id,name'])
            ->where('status', '!=', AssessmentStatus::Cancelled->value)
            ->where('fee', '>', 0)
            ->get();

        /** @var Collection<int, array> $items */
        $items = $appointments->map(fn (Appointment $a) => $this->appointmentItem($a))
            ->toBase()
            ->merge($assessments->map(fn (Assessment $a) => $this->assessmentItem($a)))
            ->sortByDesc('starts_at')
            ->values();
        $sum = fn (string $state) => round((float) $items->where('payment_status', $state)->sum('fee'), 2);
        $count = fn (string $state) => $items->where('payment_status', $state)->count();

        return [
            'currency' => $items->first()['currency'] ?? Setting::get('booking.currency', 'JOD'),
            'totals' => ['due' => $sum('due'), 'paid' => $sum('paid'), 'upcoming' => $sum('upcoming')],
            'counts' => ['due' => $count('due'), 'paid' => $count('paid'), 'upcoming' => $count('upcoming')],
            'items' => $items->all(),
        ];
    }

    private function appointmentItem(Appointment $a): array
    {
        $upcoming = in_array($a->status, self::UPCOMING_APPOINTMENT, true);

        return [
            'kind' => 'consultation',
            'appointment_id' => $a->id,
            'assessment_id' => null,
            'reference' => $a->reference,
            'description' => 'consultation',
            'child' => $a->child ? ['id' => $a->child->id, 'full_name' => $a->child->fullName()] : null,
            'consultant' => $a->consultant ? ['id' => $a->consultant->id, 'name' => $a->consultant->name] : null,
            'staff' => $a->consultant ? ['id' => $a->consultant->id, 'name' => $a->consultant->name] : null,
            'starts_at' => $a->starts_at?->toIso8601String(),
            'appointment_status' => $a->status->value,
            'status' => $a->status->value,
            ...$this->payment($a->paid_at, $upcoming, (float) $a->fee, $a->currency, $a->payment_method),
        ];
    }

    private function assessmentItem(Assessment $a): array
    {
        $upcoming = in_array($a->status, self::UPCOMING_ASSESSMENT, true);

        return [
            'kind' => 'assessment',
            'appointment_id' => null,
            'assessment_id' => $a->id,
            'reference' => $a->reference,
            'description' => 'assessment',
            'child' => $a->child ? ['id' => $a->child->id, 'full_name' => $a->child->fullName()] : null,
            'consultant' => null,
            'staff' => $a->specialist ? ['id' => $a->specialist->id, 'name' => $a->specialist->name] : null,
            'starts_at' => $a->starts_at?->toIso8601String(),
            'appointment_status' => null,
            'status' => $a->status->value,
            ...$this->payment($a->paid_at, $upcoming, (float) $a->fee, $a->currency, $a->payment_method),
        ];
    }

    private function payment($paidAt, bool $upcoming, float $fee, ?string $currency, ?string $method): array
    {
        return [
            'fee' => $fee,
            'currency' => $currency,
            'payment_status' => match (true) {
                $paidAt !== null => 'paid',
                $upcoming => 'upcoming',
                default => 'due',
            },
            'payment_method' => $method,
            'paid_at' => $paidAt?->toIso8601String(),
        ];
    }
}

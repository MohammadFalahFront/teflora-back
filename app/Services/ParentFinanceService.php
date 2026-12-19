<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Child;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * «المالية» in the parent portal: what the parent owes and what they paid. The only charges in the system are
 * consultation fees, paid at the centre. A consultation is
 *  - paid: payment recorded (any status but cancelled);
 *  - due («عليه»): unpaid, with a fee, and it took place or the child missed it;
 *  - upcoming: unpaid, with a fee, still to happen (scheduled or postponed);
 *  - cancelled ones and those without a fee are not charges and are left out.
 */
class ParentFinanceService
{
    private const HELD = [
        AppointmentStatus::InProgress, AppointmentStatus::Completed, AppointmentStatus::Incomplete,
        AppointmentStatus::Finished, AppointmentStatus::Missed,
    ];

    private const UPCOMING = [AppointmentStatus::Scheduled, AppointmentStatus::Postponed];

    public function summary(User $parent, ?int $childId = null): array
    {
        if ($childId !== null && ! Child::where('id', $childId)->where('guardian_id', $parent->id)->exists()) {
            throw ValidationException::withMessages(['child_id' => __('validation.exists', ['attribute' => 'child_id'])]);
        }

        return $this->build(Appointment::query()
            ->where('guardian_id', $parent->id)
            ->when($childId, fn ($q) => $q->where('child_id', $childId)));
    }

    /** The same summary for one child, for the dashboard's child profile. */
    public function forChild(Child $child): array
    {
        return $this->build(Appointment::query()->where('child_id', $child->id));
    }

    private function build(Builder $query): array
    {
        $appointments = $query
            ->with(['child:id,first_name,guardian_id', 'child.guardian:id,name', 'consultant:id,name'])
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->where('fee', '>', 0)
            ->latest('starts_at')
            ->get();

        $items = $appointments->map(fn (Appointment $a) => $this->item($a))->values();
        $sum = fn (string $state) => round((float) $items->where('payment_status', $state)->sum('fee'), 2);
        $count = fn (string $state) => $items->where('payment_status', $state)->count();

        return [
            'currency' => $appointments->first()?->currency ?? Setting::get('booking.currency', 'JOD'),
            'totals' => [
                'due' => $sum('due'),
                'paid' => $sum('paid'),
                'upcoming' => $sum('upcoming'),
            ],
            'counts' => [
                'due' => $count('due'),
                'paid' => $count('paid'),
                'upcoming' => $count('upcoming'),
            ],
            'items' => $items->all(),
        ];
    }

    private function item(Appointment $a): array
    {
        $state = match (true) {
            $a->paid_at !== null => 'paid',
            in_array($a->status, self::HELD, true) => 'due',
            in_array($a->status, self::UPCOMING, true) => 'upcoming',
            default => 'due',
        };

        return [
            'appointment_id' => $a->id,
            'reference' => $a->reference,
            'description' => 'consultation',
            'child' => $a->child ? ['id' => $a->child->id, 'full_name' => $a->child->fullName()] : null,
            'consultant' => $a->consultant ? ['id' => $a->consultant->id, 'name' => $a->consultant->name] : null,
            'starts_at' => $a->starts_at?->toIso8601String(),
            'appointment_status' => $a->status->value,
            'fee' => (float) $a->fee,
            'currency' => $a->currency,
            'payment_status' => $state,
            'payment_method' => $a->payment_method,
            'paid_at' => $a->paid_at?->toIso8601String(),
        ];
    }
}

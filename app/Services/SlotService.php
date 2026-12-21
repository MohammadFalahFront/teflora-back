<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\AssessmentStatus;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Appointment;
use App\Models\Assessment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Free 30-minute slots built from the consultants' weekly hours, minus days off, minus booked
 * appointments, minus the minimum notice. All dates and times here are in the center's time zone.
 */
class SlotService
{
    public function tz(): string
    {
        return config('booking.timezone');
    }

    public function step(): int
    {
        return (int) config('booking.slot_minutes');
    }

    /** "2026-12-20 09:30" in the center's zone. */
    public function parseLocal(string $value): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $value, $this->tz())->setSecond(0);
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->tz())->startOfDay();
    }

    /** The parent's window: today until the horizon. */
    public function parentWindow(): array
    {
        return [$this->today(), $this->today()->addDays((int) config('booking.horizon_days'))];
    }

    /**
     * Free slots per day and time, with the consultants free at each.
     *
     * @return array<string, array<string, list<int>>> [date => [time => [consultant ids]]]
     */
    public function free(CarbonImmutable $fromDate, CarbonImmutable $toDate, ?int $consultantId = null, ?int $ignoreAppointmentId = null): array
    {
        $consultants = $this->consultants($fromDate, $toDate, $consultantId);
        if ($consultants->isEmpty()) {
            return [];
        }

        $earliest = CarbonImmutable::now()->addHours((int) config('booking.min_notice_hours'));
        $busy = $this->busyKeys($consultants->modelKeys(), $fromDate, $toDate, $ignoreAppointmentId);
        $step = $this->step();
        $slots = [];

        for ($day = $fromDate->startOfDay(); $day->lte($toDate); $day = $day->addDay()) {
            $date = $day->toDateString();
            foreach ($consultants as $consultant) {
                if ($consultant->daysOff->contains(fn ($off) => $off->date->toDateString() === $date)) {
                    continue;
                }
                foreach ($consultant->workingHours->where('weekday', $day->dayOfWeek) as $range) {
                    $end = CarbonImmutable::parse("{$date} {$range->end_time}", $this->tz());
                    for ($t = CarbonImmutable::parse("{$date} {$range->start_time}", $this->tz()); $t->addMinutes($step)->lte($end); $t = $t->addMinutes($step)) {
                        if ($t->lt($earliest) || isset($busy[$consultant->id.'|'.$t->getTimestamp()])) {
                            continue;
                        }
                        $slots[$date][$t->format('H:i')][] = $consultant->id;
                    }
                }
            }
            if (isset($slots[$date])) {
                ksort($slots[$date]);
            }
        }

        return $slots;
    }

    /**
     * What the parent sees: the consultants who have a free time within the window, and the days and times
     * of the chosen one (or of anyone when none is chosen).
     *
     * @return array{consultants: list<array{id: int, name: string, specialization: ?string, first_date: string}>, days: list<array{date: string, times: list<string>}>}
     */
    public function parentAvailability(?int $consultantId = null): array
    {
        [$from, $to] = $this->parentWindow();
        $free = $this->free($from, $to);

        $firstDates = [];
        $days = [];
        foreach ($free as $date => $times) {
            foreach ($times as $ids) {
                foreach ($ids as $id) {
                    $firstDates[$id] ??= $date;
                }
            }
            $offered = $consultantId ? array_filter($times, fn (array $ids) => in_array($consultantId, $ids, true)) : $times;
            if ($offered) {
                $days[] = ['date' => $date, 'times' => array_keys($offered)];
            }
        }

        $consultants = User::query()->whereKey(array_keys($firstDates))->with('specialization')->orderBy('name')->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'specialization' => $user->specialization?->name,
                'first_date' => $firstDates[$user->id],
            ])->all();

        return ['consultants' => $consultants, 'days' => $days];
    }

    /**
     * A free consultant at a parent-bookable time: the preferred one if free, otherwise the one
     * with the fewest appointments that day. Null when the time is not an offered slot.
     * With $only the parent chose this consultant, so nobody else will do.
     */
    public function pickConsultant(CarbonImmutable $startLocal, ?int $prefer = null, ?int $ignoreAppointmentId = null, ?int $only = null): ?int
    {
        [$from, $to] = $this->parentWindow();
        if ($startLocal->lt($from) || $startLocal->gt($to->endOfDay())) {
            return null;
        }

        $free = $this->free($startLocal->startOfDay(), $startLocal->startOfDay(), $only, $ignoreAppointmentId)[$startLocal->toDateString()][$startLocal->format('H:i')] ?? [];
        if (! $free) {
            return null;
        }
        if ($prefer && in_array($prefer, $free, true)) {
            return $prefer;
        }

        $load = Appointment::query()->whereIn('consultant_id', $free)->whereIn('status', AppointmentStatus::busy())
            ->whereBetween('starts_at', [$startLocal->startOfDay()->utc(), $startLocal->endOfDay()->utc()])
            ->selectRaw('consultant_id, count(*) as total')->groupBy('consultant_id')->pluck('total', 'consultant_id');

        return collect($free)->sortBy(fn (int $id) => [(int) ($load[$id] ?? 0), $id])->first();
    }

    /** Staff may book any half hour for a consultant who has nothing else then (hours not enforced). */
    public function consultantIsFree(int $consultantId, CarbonImmutable $startLocal, ?int $ignoreAppointmentId = null): bool
    {
        $start = $startLocal->utc();

        return $this->userIsFree($consultantId, $start, $start->addMinutes($this->step()), $ignoreAppointmentId);
    }

    /**
     * Nothing else holds this person's time between start and end (UTC): no consultation they conduct,
     * no assessment they give (someone can be both consultant and specialist).
     */
    public function userIsFree(int $userId, CarbonImmutable $startUtc, CarbonImmutable $endUtc, ?int $ignoreAppointmentId = null, ?int $ignoreAssessmentId = null): bool
    {
        $overlaps = fn ($q) => $q->where('starts_at', '<', $endUtc)->where('ends_at', '>', $startUtc);

        return ! Appointment::query()->where('consultant_id', $userId)->whereIn('status', AppointmentStatus::busy())
            ->where($overlaps)->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))->exists()
            && ! Assessment::query()->where('specialist_id', $userId)->whereIn('status', AssessmentStatus::busy())
                ->where($overlaps)->when($ignoreAssessmentId, fn ($q) => $q->whereKeyNot($ignoreAssessmentId))->exists();
    }

    /** @return Collection<int, User> */
    private function consultants(CarbonImmutable $fromDate, CarbonImmutable $toDate, ?int $consultantId): Collection
    {
        return User::query()
            ->where('type', UserType::Employee)->where('status', UserStatus::Active)->where('is_consultant', true)
            ->when($consultantId, fn ($q) => $q->whereKey($consultantId))
            ->with(['workingHours', 'daysOff' => fn ($q) => $q->whereBetween('date', [$fromDate->toDateString(), $toDate->toDateString()])])
            ->get();
    }

    /** @return array<string, int> "consultantId|timestamp" => index */
    private function busyKeys(array $consultantIds, CarbonImmutable $fromDate, CarbonImmutable $toDate, ?int $ignore): array
    {
        return Appointment::query()
            ->whereIn('consultant_id', $consultantIds)
            ->whereIn('status', AppointmentStatus::busy())
            ->whereBetween('starts_at', [$fromDate->startOfDay()->utc(), $toDate->endOfDay()->utc()])
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore))
            ->get(['consultant_id', 'starts_at'])
            ->map(fn (Appointment $a) => $a->consultant_id.'|'.$a->starts_at->getTimestamp())
            ->flip()->all()
            + $this->assessmentKeys($consultantIds, $fromDate, $toDate);
    }

    /** Every half hour a consultant who is also a specialist spends assessing. @return array<string, bool> */
    private function assessmentKeys(array $userIds, CarbonImmutable $fromDate, CarbonImmutable $toDate): array
    {
        $keys = [];
        $step = $this->step() * 60;
        $assessments = Assessment::query()->whereIn('specialist_id', $userIds)->whereIn('status', AssessmentStatus::busy())
            ->where('starts_at', '<=', $toDate->endOfDay()->utc())->where('ends_at', '>', $fromDate->startOfDay()->utc())
            ->get(['specialist_id', 'starts_at', 'ends_at']);
        foreach ($assessments as $assessment) {
            // Each slot start that would overlap: from (start - step, end).
            $first = intdiv($assessment->starts_at->getTimestamp() - $step + 1, $step) * $step + $step;
            for ($t = $first; $t < $assessment->ends_at->getTimestamp(); $t += $step) {
                $keys[$assessment->specialist_id.'|'.$t] = true;
            }
        }

        return $keys;
    }
}

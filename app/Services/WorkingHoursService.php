<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\ScheduleException;
use App\Models\DayOff;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Consultants and Milestone specialists (active employees marked "is_consultant" / "is_specialist" on the users page), their weekly
 * working hours and their days off. Slots for booking are built from these in part 2.
 *
 * @extends BaseService<User>
 */
class WorkingHoursService extends BaseService
{
    protected string $model = User::class;

    protected array $with = ['specialization:id,name', 'workingHours'];

    protected array $searchable = ['name', 'email', 'phone'];

    protected string $orderBy = 'name';

    protected string $orderDirection = 'asc';

    protected function query(): Builder
    {
        return User::query()
            ->where('type', UserType::Employee)
            ->where('status', UserStatus::Active)
            ->where(fn ($q) => $q->where('is_consultant', true)->orWhere('is_specialist', true))
            ->withCount(['daysOff as upcoming_days_off_count' => fn ($q) => $q->whereDate('date', '>=', today())]);
    }

    public function show(Model $model): Model
    {
        $this->ensureConsultant($model);

        return $model->load([
            'specialization:id,name',
            'workingHours',
            'daysOff' => fn ($q) => $q->whereDate('date', '>=', today()),
        ]);
    }

    public function ensureConsultant(User $user): void
    {
        if ($user->type !== UserType::Employee || (! $user->is_consultant && ! $user->is_specialist)) {
            throw ScheduleException::notConsultant();
        }
    }

    /**
     * Replace the whole week. Each range: weekday, start_time, end_time ("HH:MM", on :00 or :30).
     *
     * @param  list<array{weekday: int, start_time: string, end_time: string}>  $hours
     */
    public function setWeek(User $user, array $hours): User
    {
        $this->ensureConsultant($user);

        foreach (collect($hours)->groupBy('weekday') as $weekday => $ranges) {
            $sorted = $ranges->sortBy('start_time')->values();
            for ($i = 1; $i < $sorted->count(); $i++) {
                if ($sorted[$i]['start_time'] < $sorted[$i - 1]['end_time']) {
                    throw ScheduleException::overlap((int) $weekday);
                }
            }
        }

        DB::transaction(function () use ($user, $hours) {
            $user->workingHours()->delete();
            foreach ($hours as $range) {
                $user->workingHours()->create([
                    'weekday' => $range['weekday'],
                    'start_time' => $range['start_time'],
                    'end_time' => $range['end_time'],
                ]);
            }
        });

        return $this->show($user->refresh());
    }

    public function addDayOff(User $user, array $data): DayOff
    {
        $this->ensureConsultant($user);

        if ($user->daysOff()->whereDate('date', $data['date'])->exists()) {
            throw ScheduleException::dayOffExists();
        }

        return $user->daysOff()->create($data);
    }

    public function deleteDayOff(DayOff $dayOff): void
    {
        $dayOff->delete();
    }
}

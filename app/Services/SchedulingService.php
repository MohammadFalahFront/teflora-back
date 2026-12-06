<?php

namespace App\Services;

use App\Exceptions\SchedulingException;
use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Child;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SchedulingService
{
    public function workingHours(array $params): LengthAwarePaginator
    {
        $query = WorkingHour::query()->with(['employee.user', 'shift']);
        foreach (['employee_id', 'shift_id', 'day_of_week'] as $filter) {
            if (isset($params[$filter]) && $params[$filter] !== '') {
                $query->where($filter, $params[$filter]);
            }
        }

        return $this->paginate($query, $params, 'day_of_week', 'asc', []);
    }

    public function workingHour(WorkingHour $workingHour): WorkingHour
    {
        return $workingHour->load(['employee.user', 'shift']);
    }

    public function createWorkingHour(array $data): WorkingHour
    {
        $data = $this->normalizeWorkingHour($data);
        $this->ensureWorkingHourDoesNotOverlap($data);

        return $this->workingHour(WorkingHour::create($data));
    }

    public function updateWorkingHour(WorkingHour $workingHour, array $data): WorkingHour
    {
        $data = $this->normalizeWorkingHour([...$workingHour->getAttributes(), ...$data]);
        $this->ensureWorkingHourDoesNotOverlap($data, $workingHour->id);
        $workingHour->update(Arr::only($data, [
            'employee_id', 'shift_id', 'day_of_week', 'start_time', 'end_time',
            'is_day_off', 'effective_from', 'effective_to',
        ]));

        return $this->workingHour($workingHour->refresh());
    }

    public function deleteWorkingHour(WorkingHour $workingHour): void
    {
        $workingHour->delete();
    }

    public function holidays(array $params): LengthAwarePaginator
    {
        $query = Holiday::query();
        if (! empty($params['date_from'])) {
            $query->whereDate('end_date', '>=', $params['date_from']);
        }
        if (! empty($params['date_to'])) {
            $query->whereDate('start_date', '<=', $params['date_to']);
        }

        return $this->paginate($query, $params, 'start_date', 'asc', ['name']);
    }

    public function holiday(Holiday $holiday): Holiday
    {
        return $holiday;
    }

    public function createHoliday(array $data): Holiday
    {
        return Holiday::create($data);
    }

    public function updateHoliday(Holiday $holiday, array $data): Holiday
    {
        $holiday->update($data);

        return $holiday->refresh();
    }

    public function deleteHoliday(Holiday $holiday): void
    {
        $holiday->delete();
    }

    public function rooms(array $params): LengthAwarePaginator
    {
        return $this->paginate(Room::query()->withCount('availabilitySlots'), $params, 'id', 'desc', ['name', 'type']);
    }

    public function roomOptions(): Collection
    {
        return Room::query()->where('is_active', true)->orderBy('id')->get();
    }

    public function room(Room $room): Room
    {
        return $room->loadCount('availabilitySlots')->load('availabilitySlots.employee.user');
    }

    public function createRoom(array $data): Room
    {
        return Room::create($data);
    }

    public function updateRoom(Room $room, array $data): Room
    {
        $room->update($data);

        return $room->refresh();
    }

    public function deleteRoom(Room $room): void
    {
        if ($room->availabilitySlots()->exists() || Booking::query()->where('room_id', $room->id)->exists()) {
            throw SchedulingException::inUse('room');
        }

        $room->delete();
    }

    public function programs(array $params): LengthAwarePaginator
    {
        $query = Program::query()->withCount('services');
        if (isset($params['is_active']) && $params['is_active'] !== '') {
            $query->where('is_active', $params['is_active']);
        }

        return $this->paginate($query, $params, 'sort_order', 'asc', ['name', 'slug']);
    }

    public function programOptions(): Collection
    {
        return Program::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    public function program(Program $program): Program
    {
        return $program->load('services')->loadCount('services');
    }

    public function createProgram(array $data): Program
    {
        return Program::create($data);
    }

    public function updateProgram(Program $program, array $data): Program
    {
        $program->update($data);

        return $program->refresh();
    }

    public function deleteProgram(Program $program): void
    {
        if ($program->services()->exists()) {
            throw SchedulingException::inUse('program');
        }

        $program->delete();
    }

    public function services(array $params): LengthAwarePaginator
    {
        $query = Service::query()->with(['program', 'specialization']);
        foreach (['program_id', 'specialization_id', 'type', 'is_active'] as $filter) {
            if (isset($params[$filter]) && $params[$filter] !== '') {
                $query->where($filter, $params[$filter]);
            }
        }

        return $this->paginate($query, $params, 'code', 'asc', ['code', 'name']);
    }

    public function serviceOptions(): Collection
    {
        return Service::query()->with(['program', 'specialization'])->where('is_active', true)->orderBy('code')->get();
    }

    public function service(Service $service): Service
    {
        return $service->load(['program', 'specialization']);
    }

    public function createService(array $data): Service
    {
        $data['code'] = Str::upper($data['code']);

        return Service::create($data);
    }

    public function updateService(Service $service, array $data): Service
    {
        if (isset($data['code'])) {
            $data['code'] = Str::upper($data['code']);
        }
        $service->update($data);

        return $service->refresh();
    }

    public function deleteService(Service $service): void
    {
        if (Booking::query()->where('service_id', $service->id)->exists()) {
            throw SchedulingException::inUse('service');
        }

        $service->delete();
    }

    public function availabilitySlots(array $params): LengthAwarePaginator
    {
        $query = AvailabilitySlot::query()
            ->with(['employee.user', 'room'])
            ->withCount(['bookings as bookings_count' => fn (Builder $bookings) => $bookings
                ->where('status', '!=', 'cancelled')
                ->where('acceptance', '!=', 'rejected')]);
        foreach (['employee_id', 'room_id', 'status'] as $filter) {
            if (isset($params[$filter]) && $params[$filter] !== '') {
                $query->where($filter, $params[$filter]);
            }
        }
        $this->applyDateFilters($query, $params, 'starts_at');

        return $this->paginate($query, $params, 'starts_at', 'asc', ['title']);
    }

    public function availabilityOptions(): Collection
    {
        return AvailabilitySlot::query()
            ->with(['employee.user', 'room'])
            ->withCount(['bookings as bookings_count' => fn (Builder $bookings) => $bookings
                ->where('status', '!=', 'cancelled')
                ->where('acceptance', '!=', 'rejected')])
            ->where('status', 'available')
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get();
    }

    public function availabilitySlot(AvailabilitySlot $slot): AvailabilitySlot
    {
        return $slot->load(['employee.user', 'room'])->loadCount([
            'bookings as bookings_count' => fn (Builder $bookings) => $bookings
                ->where('status', '!=', 'cancelled')
                ->where('acceptance', '!=', 'rejected'),
        ]);
    }

    public function createAvailabilitySlot(array $data, User $actor): AvailabilitySlot
    {
        return DB::transaction(function () use ($data, $actor) {
            $data['created_by'] = $actor->id;
            $this->assertSlotSchedule($data);
            $this->assertSlotDoesNotOverlap($data);

            return $this->availabilitySlot(AvailabilitySlot::create($data));
        });
    }

    public function updateAvailabilitySlot(AvailabilitySlot $slot, array $data): AvailabilitySlot
    {
        return DB::transaction(function () use ($slot, $data) {
            $slot = AvailabilitySlot::query()->lockForUpdate()->findOrFail($slot->id);
            $attributes = [...$slot->getAttributes(), ...$data];
            $bookedCount = $slot->bookings()
                ->where('status', '!=', 'cancelled')
                ->where('acceptance', '!=', 'rejected')
                ->count();
            if ($bookedCount > 0 && (
                ($data['status'] ?? $slot->status) !== 'available'
                || (int) ($data['capacity'] ?? $slot->capacity) < $bookedCount
                || (int) ($data['employee_id'] ?? $slot->employee_id) !== (int) $slot->employee_id
                || (int) (array_key_exists('room_id', $data) ? $data['room_id'] : $slot->room_id) !== (int) $slot->room_id
            )) {
                throw SchedulingException::inUse('availability slot');
            }
            $this->assertSlotSchedule($attributes, $slot->id);
            $this->assertSlotDoesNotOverlap($attributes, $slot->id);
            $slot->update($data);

            return $this->availabilitySlot($slot->refresh());
        });
    }

    public function deleteAvailabilitySlot(AvailabilitySlot $slot): void
    {
        if ($slot->bookings()->exists()) {
            throw SchedulingException::inUse('availability slot');
        }

        $slot->delete();
    }

    public function bookings(array $params): LengthAwarePaginator
    {
        $query = Booking::query()->with([
            'child', 'guardian.user', 'employee.user', 'room', 'service',
            'availabilitySlot', 'bookingRequest',
        ]);
        foreach (['child_id', 'employee_id', 'room_id', 'service_id', 'status', 'acceptance'] as $filter) {
            if (isset($params[$filter]) && $params[$filter] !== '') {
                $query->where($filter, $params[$filter]);
            }
        }
        $this->applyDateFilters($query, $params, 'starts_at');
        if (! empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('reference', 'like', "%{$term}%")
                ->orWhere('requester_name', 'like', "%{$term}%")
                ->orWhere('requester_phone', 'like', "%{$term}%")
                ->orWhereHas('child', fn (Builder $child) => $child
                    ->where('file_no', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%"))
                ->orWhereHas('employee.user', fn (Builder $user) => $user->where('name', 'like', "%{$term}%")));
        }

        return $this->paginate($query, $params, 'starts_at', 'asc', []);
    }

    public function bookingOptions(): Collection
    {
        return Booking::query()->with('child')->where('status', '!=', 'cancelled')->orderByDesc('starts_at')->get();
    }

    public function booking(Booking $booking): Booking
    {
        return $booking->load([
            'child.guardians.user', 'guardian.user', 'employee.user', 'room', 'service',
            'availabilitySlot', 'bookingRequest', 'parentBooking',
        ]);
    }

    public function createBooking(array $data, User $actor): Booking
    {
        return DB::transaction(function () use ($data, $actor) {
            $slot = AvailabilitySlot::query()->lockForUpdate()->findOrFail($data['availability_slot_id']);
            Child::query()->lockForUpdate()->findOrFail($data['child_id']);
            $data['starts_at'] = Carbon::parse($data['starts_at']);
            $data['ends_at'] = Carbon::parse($data['ends_at']);
            $this->assertBookingFitsSlot($data, $slot);
            $this->assertBookingScheduleIsValid($data['starts_at'], $data['ends_at']);
            $this->assertNoBookingConflict($data + [
                'employee_id' => $slot->employee_id,
                'room_id' => $slot->room_id,
            ]);
            $this->assertSlotHasCapacity($slot);

            $data = $this->bookingAttributes($data, $slot, $actor);
            $data['reference'] = $this->bookingReference();

            return $this->booking(Booking::create($data));
        });
    }

    public function updateBooking(Booking $booking, array $data, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $data, $actor) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $attributes = $data;
            $desiredStatus = $data['status'] ?? $booking->status;
            $scheduleChanged = isset($data['availability_slot_id'])
                || isset($data['starts_at'])
                || isset($data['ends_at'])
                || isset($data['type'])
                || isset($data['child_id']);
            $desiredAcceptance = $data['acceptance'] ?? $booking->acceptance;
            $reservingAgain = ($booking->status === 'cancelled' && $desiredStatus !== 'cancelled')
                || ($booking->acceptance === 'rejected' && $desiredAcceptance !== 'rejected');
            $slot = null;
            if (($scheduleChanged || $reservingAgain) && $desiredStatus !== 'cancelled') {
                $slotId = $data['availability_slot_id'] ?? $booking->availability_slot_id;
                if (! $slotId) {
                    throw SchedulingException::slotUnavailable();
                }
                $slot = AvailabilitySlot::query()->lockForUpdate()->findOrFail($slotId);
                Child::query()->lockForUpdate()->findOrFail($data['child_id'] ?? $booking->child_id);
                $attributes['starts_at'] = Carbon::parse($data['starts_at'] ?? $booking->starts_at);
                $attributes['ends_at'] = Carbon::parse($data['ends_at'] ?? $booking->ends_at);
                $attributes['type'] = $data['type'] ?? $booking->type;
                $attributes['child_id'] = $data['child_id'] ?? $booking->child_id;
                $this->assertBookingFitsSlot($attributes, $slot);
                $this->assertBookingScheduleIsValid($attributes['starts_at'], $attributes['ends_at']);
                $this->assertNoBookingConflict($attributes + [
                    'availability_slot_id' => $slot->id,
                    'employee_id' => $slot->employee_id,
                    'room_id' => $slot->room_id,
                ], $booking->id);
                if ($desiredStatus !== 'cancelled') {
                    $this->assertSlotHasCapacity($slot, $booking->id);
                }
                $attributes['availability_slot_id'] = $slot->id;
                $attributes['employee_id'] = $slot->employee_id;
                $attributes['room_id'] = $slot->room_id;
            }
            if (($data['status'] ?? $booking->status) === 'cancelled' && $booking->status !== 'cancelled') {
                $attributes['cancelled_at'] = now();
                $attributes['cancelled_by'] = $actor->id;
            }
            if (($data['status'] ?? null) && $data['status'] !== 'cancelled') {
                $attributes['cancelled_at'] = null;
                $attributes['cancelled_by'] = null;
            }
            if (isset($data['service_id'])) {
                $attributes['price'] = $data['price'] ?? Service::find($data['service_id'])?->price;
            }
            $booking->update($attributes);

            return $this->booking($booking->refresh());
        });
    }

    public function deleteBooking(Booking $booking, User $actor): void
    {
        DB::transaction(function () use ($booking, $actor) {
            if ($booking->status !== 'cancelled') {
                $booking->update([
                    'status' => 'cancelled',
                    'acceptance' => 'rejected',
                    'cancelled_at' => now(),
                    'cancelled_by' => $actor->id,
                    'cancellation_reason' => $booking->cancellation_reason ?? 'Deleted by administrator',
                ]);
            }
            $booking->delete();
        });
    }

    private function paginate(
        Builder $query,
        array $params,
        string $orderBy,
        string $direction = 'asc',
        array $searchColumns = [],
    ): LengthAwarePaginator {
        if (! empty($params['search']) && $searchColumns !== []) {
            $term = trim($params['search']);
            $query->where(function (Builder $builder) use ($term, $searchColumns) {
                foreach ($searchColumns as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $relatedColumn] = explode('.', $column, 2);
                        $builder->orWhereHas($relation, fn (Builder $related) => $related->where($relatedColumn, 'like', "%{$term}%"));
                    } else {
                        $builder->orWhere($column, 'like', "%{$term}%");
                    }
                }
            });
        }

        return $query->orderBy($orderBy, $direction)->orderBy('id', $direction)
            ->paginate(min((int) ($params['per_page'] ?? 10), 100), ['*'], 'page', max((int) ($params['page'] ?? 1), 1));
    }

    private function applyDateFilters(Builder $query, array $params, string $column): void
    {
        if (! empty($params['date_from'])) {
            $query->whereDate($column, '>=', $params['date_from']);
        }
        if (! empty($params['date_to'])) {
            $query->whereDate($column, '<=', $params['date_to']);
        }
    }

    private function normalizeWorkingHour(array $data): array
    {
        if (($data['is_day_off'] ?? false) || empty($data['start_time']) || empty($data['end_time'])) {
            $data['start_time'] = '00:00';
            $data['end_time'] = '00:00';
        }
        if (($data['employee_id'] ?? null) && ($data['shift_id'] ?? null)) {
            throw SchedulingException::invalidWorkingHours();
        }

        return $data;
    }

    private function ensureWorkingHourDoesNotOverlap(array $data, ?int $ignoreId = null): void
    {
        if ($data['is_day_off'] ?? false) {
            return;
        }

        $query = WorkingHour::query()
            ->where('day_of_week', $data['day_of_week'])
            ->where('id', '!=', $ignoreId ?? 0)
            ->where(function (Builder $builder) use ($data) {
                $builder->where('employee_id', $data['employee_id'] ?? null)
                    ->where('shift_id', $data['shift_id'] ?? null);
            })
            ->where('is_day_off', false)
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time']);
        if (! empty($data['effective_from'])) {
            $query->where(fn (Builder $builder) => $builder
                ->whereNull('effective_to')
                ->orWhereDate('effective_to', '>=', $data['effective_from']));
        }
        if (! empty($data['effective_to'])) {
            $query->where(fn (Builder $builder) => $builder
                ->whereNull('effective_from')
                ->orWhereDate('effective_from', '<=', $data['effective_to']));
        }

        if ($query->exists()) {
            throw SchedulingException::invalidWorkingHours();
        }
    }

    private function assertSlotSchedule(array $data, ?int $ignoreId = null): void
    {
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);
        if ($startsAt->isPast() || $endsAt->lessThanOrEqualTo($startsAt) || $startsAt->toDateString() !== $endsAt->toDateString()) {
            throw SchedulingException::slotUnavailable();
        }

        $employee = Employee::with('shift')->lockForUpdate()->findOrFail($data['employee_id']);
        if ($employee->status !== 'active') {
            throw SchedulingException::slotUnavailable();
        }

        $roomId = $data['room_id'] ?? null;
        if ($roomId) {
            $room = Room::query()->lockForUpdate()->findOrFail($roomId);
            if (! $room->is_active || (int) $data['capacity'] > $room->capacity) {
                throw SchedulingException::slotUnavailable();
            }
        }
        if ($this->overlapsHoliday($startsAt, $endsAt)) {
            throw SchedulingException::holiday();
        }
        $this->assertWithinWorkingHours($employee, $startsAt, $endsAt);
    }

    private function assertSlotDoesNotOverlap(array $data, ?int $ignoreId = null): void
    {
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);
        $overlap = AvailabilitySlot::query()
            ->where('id', '!=', $ignoreId ?? 0)
            ->where('status', 'available')
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->where(function (Builder $builder) use ($data) {
                $builder->where('employee_id', $data['employee_id']);
                if (! empty($data['room_id'])) {
                    $builder->orWhere('room_id', $data['room_id']);
                }
            })
            ->exists();
        if ($overlap) {
            throw SchedulingException::slotUnavailable();
        }
    }

    private function assertBookingFitsSlot(array $data, AvailabilitySlot $slot): void
    {
        if (
            $slot->status !== 'available'
            || ! in_array($data['type'], $slot->allowed_types ?? [], true)
            || Carbon::parse($data['starts_at'])->lessThan($slot->starts_at)
            || Carbon::parse($data['ends_at'])->greaterThan($slot->ends_at)
            || Carbon::parse($data['ends_at'])->lessThanOrEqualTo(Carbon::parse($data['starts_at']))
        ) {
            throw SchedulingException::slotUnavailable();
        }
    }

    private function assertSlotHasCapacity(AvailabilitySlot $slot, ?int $ignoreBookingId = null): void
    {
        $booked = $slot->bookings()
            ->where('status', '!=', 'cancelled')
            ->where('acceptance', '!=', 'rejected')
            ->when($ignoreBookingId, fn (Builder $query) => $query->where('id', '!=', $ignoreBookingId))
            ->count();
        if ($booked >= $slot->capacity) {
            throw SchedulingException::slotCapacity();
        }
    }

    private function assertNoBookingConflict(array $data, ?int $ignoreBookingId = null): void
    {
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);
        $query = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->where('acceptance', '!=', 'rejected')
            ->when($ignoreBookingId, fn (Builder $builder) => $builder->where('id', '!=', $ignoreBookingId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->where(function (Builder $builder) use ($data) {
                if (! empty($data['child_id'])) {
                    $builder->orWhere('child_id', $data['child_id']);
                }
                if (! empty($data['employee_id']) || ! empty($data['room_id'])) {
                    $builder->orWhere(function (Builder $resourceConflict) use ($data) {
                        $resourceConflict->where(fn (Builder $builder) => $builder
                            ->whereNull('availability_slot_id')
                            ->orWhere('availability_slot_id', '!=', $data['availability_slot_id']));
                        $resourceConflict->where(function (Builder $resources) use ($data) {
                            if (! empty($data['employee_id'])) {
                                $resources->orWhere('employee_id', $data['employee_id']);
                            }
                            if (! empty($data['room_id'])) {
                                $resources->orWhere('room_id', $data['room_id']);
                            }
                        });
                    });
                }
            });
        if ($query->exists()) {
            throw SchedulingException::bookingConflict();
        }
    }

    private function assertBookingScheduleIsValid(CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        if ($startsAt->isPast()) {
            throw SchedulingException::slotUnavailable();
        }
        if ($this->overlapsHoliday($startsAt, $endsAt)) {
            throw SchedulingException::holiday();
        }
    }

    private function bookingAttributes(array $data, AvailabilitySlot $slot, User $actor): array
    {
        $data['employee_id'] = $slot->employee_id;
        $data['room_id'] = $slot->room_id;
        $data['created_by'] = $actor->id;
        $data['created_via'] = 'admin';
        $data['status'] ??= 'pending';
        $data['acceptance'] ??= 'pending';
        $data['location_type'] ??= 'in_person';
        $data['payment_status'] ??= 'unpaid';
        $data['uses_aids'] ??= false;
        if (! isset($data['price']) && ! empty($data['service_id'])) {
            $data['price'] = Service::find($data['service_id'])?->price;
        }

        return $data;
    }

    private function bookingReference(): string
    {
        do {
            $reference = 'TB-'.Str::upper(Str::random(8));
        } while (Booking::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    private function overlapsHoliday(CarbonInterface $startsAt, CarbonInterface $endsAt): bool
    {
        $startDate = $startsAt->toDateString();
        $endDate = $endsAt->toDateString();
        $ordinaryHoliday = Holiday::query()
            ->where('is_recurring', false)
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();
        if ($ordinaryHoliday) {
            return true;
        }

        foreach (Holiday::query()->where('is_recurring', true)->get(['start_date', 'end_date']) as $holiday) {
            for ($year = $startsAt->year - 1; $year <= $endsAt->year; $year++) {
                $holidayRange = $this->recurringHolidayRange($holiday, $year);
                if ($holidayRange !== null
                    && $holidayRange[0]->lessThanOrEqualTo($endsAt)
                    && $holidayRange[1]->greaterThanOrEqualTo($startsAt)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function assertWithinWorkingHours(Employee $employee, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $day = $startsAt->dayOfWeek;
        $from = $startsAt->toDateString();
        $to = $endsAt->toDateString();
        $matchingDate = fn (Builder $query) => $query
            ->where(fn (Builder $builder) => $builder->whereNull('effective_from')->orWhereDate('effective_from', '<=', $from))
            ->where(fn (Builder $builder) => $builder->whereNull('effective_to')->orWhereDate('effective_to', '>=', $to));
        $specific = WorkingHour::query()
            ->where('employee_id', $employee->id)
            ->where('day_of_week', $day)
            ->where($matchingDate)
            ->get();
        $shiftHours = $specific->isEmpty() && $employee->shift_id
            ? WorkingHour::query()
                ->whereNull('employee_id')
                ->where('shift_id', $employee->shift_id)
                ->where('day_of_week', $day)
                ->where($matchingDate)
                ->get()
            : null;
        $hours = $specific->isNotEmpty()
            ? $specific
            : ($shiftHours?->isNotEmpty()
                ? $shiftHours
                : WorkingHour::query()
                    ->whereNull('employee_id')
                    ->whereNull('shift_id')
                    ->where('day_of_week', $day)
                    ->where($matchingDate)
                    ->get());
        if ($hours->isEmpty()) {
            return;
        }
        $covered = $hours->contains(fn (WorkingHour $hour) => ! $hour->is_day_off
            && $hour->start_time <= $startsAt->format('H:i:s')
            && $hour->end_time >= $endsAt->format('H:i:s'));
        if (! $covered) {
            throw SchedulingException::invalidWorkingHours();
        }
    }

    /**
     * @return array{Carbon, Carbon}|null
     */
    private function recurringHolidayRange(Holiday $holiday, int $year): ?array
    {
        $startMonth = $holiday->start_date->month;
        $startDay = $holiday->start_date->day;
        $endMonth = $holiday->end_date->month;
        $endDay = $holiday->end_date->day;
        if (! checkdate($startMonth, $startDay, $year)) {
            return null;
        }

        $endYear = ($endMonth < $startMonth || ($endMonth === $startMonth && $endDay < $startDay))
            ? $year + 1
            : $year;
        if (! checkdate($endMonth, $endDay, $endYear)) {
            return null;
        }

        return [
            Carbon::create($year, $startMonth, $startDay)->startOfDay(),
            Carbon::create($endYear, $endMonth, $endDay)->endOfDay(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AvailabilitySlotRequest;
use App\Http\Requests\Admin\BookingRequest;
use App\Http\Requests\Admin\HolidayRequest;
use App\Http\Requests\Admin\ProgramRequest;
use App\Http\Requests\Admin\RoomRequest;
use App\Http\Requests\Admin\SchedulingIndexRequest;
use App\Http\Requests\Admin\ServiceRequest;
use App\Http\Requests\Admin\WorkingHourRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\BookingSummaryResource;
use App\Http\Resources\SchedulingResource;
use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Child;
use App\Models\Guardian;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Room;
use App\Models\Service;
use App\Models\WorkingHour;
use App\Services\SchedulingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchedulingController extends Controller
{
    public function __construct(private readonly SchedulingService $service) {}

    public function workingHours(SchedulingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->workingHours($request->validated()), null, SchedulingResource::class);
    }

    public function workingHour(WorkingHour $workingHour): JsonResponse
    {
        return ApiResponse::success(new SchedulingResource($this->service->workingHour($workingHour)));
    }

    public function storeWorkingHour(WorkingHourRequest $request): JsonResponse
    {
        return ApiResponse::created(new SchedulingResource($this->service->createWorkingHour($request->validated())));
    }

    public function updateWorkingHour(WorkingHourRequest $request, WorkingHour $workingHour): JsonResponse
    {
        return ApiResponse::updated(new SchedulingResource($this->service->updateWorkingHour($workingHour, $request->validated())));
    }

    public function destroyWorkingHour(WorkingHour $workingHour): JsonResponse
    {
        $this->service->deleteWorkingHour($workingHour);

        return ApiResponse::deleted();
    }

    public function holidays(SchedulingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->holidays($request->validated()), null, SchedulingResource::class);
    }

    public function holiday(Holiday $holiday): JsonResponse
    {
        return ApiResponse::success(new SchedulingResource($this->service->holiday($holiday)));
    }

    public function storeHoliday(HolidayRequest $request): JsonResponse
    {
        return ApiResponse::created(new SchedulingResource($this->service->createHoliday($request->validated())));
    }

    public function updateHoliday(HolidayRequest $request, Holiday $holiday): JsonResponse
    {
        return ApiResponse::updated(new SchedulingResource($this->service->updateHoliday($holiday, $request->validated())));
    }

    public function destroyHoliday(Holiday $holiday): JsonResponse
    {
        $this->service->deleteHoliday($holiday);

        return ApiResponse::deleted();
    }

    public function rooms(SchedulingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->rooms($request->validated()), null, SchedulingResource::class);
    }

    public function roomOptions(): JsonResponse
    {
        return ApiResponse::success($this->service->roomOptions()->map(fn (Room $room) => [
            'id' => $room->id,
            'name' => $room->getTranslation('name', app()->getLocale()),
            'capacity' => $room->capacity,
        ]));
    }

    public function room(Room $room): JsonResponse
    {
        return ApiResponse::success(new SchedulingResource($this->service->room($room)));
    }

    public function storeRoom(RoomRequest $request): JsonResponse
    {
        return ApiResponse::created(new SchedulingResource($this->service->createRoom($request->validated())));
    }

    public function updateRoom(RoomRequest $request, Room $room): JsonResponse
    {
        return ApiResponse::updated(new SchedulingResource($this->service->updateRoom($room, $request->validated())));
    }

    public function destroyRoom(Room $room): JsonResponse
    {
        $this->service->deleteRoom($room);

        return ApiResponse::deleted();
    }

    public function programs(SchedulingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->programs($request->validated()), null, SchedulingResource::class);
    }

    public function programOptions(): JsonResponse
    {
        return ApiResponse::success($this->service->programOptions()->map(fn (Program $program) => [
            'id' => $program->id,
            'name' => $program->getTranslation('name', app()->getLocale()),
        ]));
    }

    public function program(Program $program): JsonResponse
    {
        return ApiResponse::success(new SchedulingResource($this->service->program($program)));
    }

    public function storeProgram(ProgramRequest $request): JsonResponse
    {
        return ApiResponse::created(new SchedulingResource($this->service->createProgram($request->validated())));
    }

    public function updateProgram(ProgramRequest $request, Program $program): JsonResponse
    {
        return ApiResponse::updated(new SchedulingResource($this->service->updateProgram($program, $request->validated())));
    }

    public function destroyProgram(Program $program): JsonResponse
    {
        $this->service->deleteProgram($program);

        return ApiResponse::deleted();
    }

    public function services(SchedulingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->services($request->validated()), null, SchedulingResource::class);
    }

    public function serviceOptions(): JsonResponse
    {
        return ApiResponse::success($this->service->serviceOptions()->map(fn (Service $service) => [
            'id' => $service->id,
            'code' => $service->code,
            'name' => $service->getTranslation('name', app()->getLocale()),
            'type' => $service->type,
        ]));
    }

    public function service(Service $service): JsonResponse
    {
        return ApiResponse::success(new SchedulingResource($this->service->service($service)));
    }

    public function storeService(ServiceRequest $request): JsonResponse
    {
        return ApiResponse::created(new SchedulingResource($this->service->createService($request->validated())));
    }

    public function updateService(ServiceRequest $request, Service $service): JsonResponse
    {
        return ApiResponse::updated(new SchedulingResource($this->service->updateService($service, $request->validated())));
    }

    public function destroyService(Service $service): JsonResponse
    {
        $this->service->deleteService($service);

        return ApiResponse::deleted();
    }

    public function availabilitySlots(SchedulingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->availabilitySlots($request->validated()), null, SchedulingResource::class);
    }

    public function availabilitySlotOptions(): JsonResponse
    {
        return ApiResponse::success($this->service->availabilityOptions()->map(fn (AvailabilitySlot $slot) => [
            'id' => $slot->id,
            'label' => $slot->title ?: $slot->employee?->user?->name.' · '.$slot->starts_at?->format('Y-m-d H:i'),
            'starts_at' => $slot->starts_at?->toIso8601String(),
            'ends_at' => $slot->ends_at?->toIso8601String(),
            'employee_id' => $slot->employee_id,
            'allowed_types' => $slot->allowed_types,
            'bookings_count' => $slot->bookings_count,
            'capacity' => $slot->capacity,
        ]));
    }

    public function availabilitySlot(AvailabilitySlot $availabilitySlot): JsonResponse
    {
        return ApiResponse::success(new SchedulingResource($this->service->availabilitySlot($availabilitySlot)));
    }

    public function storeAvailabilitySlot(AvailabilitySlotRequest $request): JsonResponse
    {
        return ApiResponse::created(new SchedulingResource($this->service->createAvailabilitySlot($request->validated(), $request->user())));
    }

    public function updateAvailabilitySlot(AvailabilitySlotRequest $request, AvailabilitySlot $availabilitySlot): JsonResponse
    {
        return ApiResponse::updated(new SchedulingResource($this->service->updateAvailabilitySlot($availabilitySlot, $request->validated())));
    }

    public function destroyAvailabilitySlot(AvailabilitySlot $availabilitySlot): JsonResponse
    {
        $this->service->deleteAvailabilitySlot($availabilitySlot);

        return ApiResponse::deleted();
    }

    public function bookings(SchedulingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->bookings($request->validated()), null, BookingSummaryResource::class);
    }

    public function bookingChildOptions(): JsonResponse
    {
        return ApiResponse::success(Child::query()->orderBy('id')->get()->map(fn (Child $child) => [
            'id' => $child->id,
            'name' => trim($child->getTranslation('first_name', app()->getLocale()).' '.$child->getTranslation('last_name', app()->getLocale())),
        ]));
    }

    public function bookingGuardianOptions(): JsonResponse
    {
        return ApiResponse::success(Guardian::query()->orderBy('id')->get()->map(fn (Guardian $guardian) => [
            'id' => $guardian->id,
            'name' => $guardian->getTranslation('full_name', app()->getLocale()),
        ]));
    }

    public function booking(Booking $booking): JsonResponse
    {
        return ApiResponse::success(new BookingResource($this->service->booking($booking)));
    }

    public function storeBooking(BookingRequest $request): JsonResponse
    {
        return ApiResponse::created(new BookingResource($this->service->createBooking($request->validated(), $request->user())));
    }

    public function updateBooking(BookingRequest $request, Booking $booking): JsonResponse
    {
        return ApiResponse::updated(new BookingResource($this->service->updateBooking($booking, $request->validated(), $request->user())));
    }

    public function destroyBooking(Request $request, Booking $booking): JsonResponse
    {
        $this->service->deleteBooking($booking, $request->user());

        return ApiResponse::deleted();
    }
}

<?php

namespace App\Http\Resources;

use App\Models\AvailabilitySlot;
use App\Models\Holiday;
use App\Models\Program;
use App\Models\Room;
use App\Models\Service;
use App\Models\WorkingHour;
use Illuminate\Http\Request;
use LogicException;

class SchedulingResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return match (true) {
            $this->resource instanceof WorkingHour => $this->workingHour(),
            $this->resource instanceof Holiday => $this->holiday(),
            $this->resource instanceof Room => $this->room(),
            $this->resource instanceof Program => $this->program(),
            $this->resource instanceof Service => $this->service(),
            $this->resource instanceof AvailabilitySlot => $this->availabilitySlot(),
            default => throw new LogicException('Unsupported scheduling resource.'),
        };
    }

    private function workingHour(): array
    {
        return [
            'id' => $this->id,
            'shift_id' => $this->shift_id,
            'shift_name' => $this->whenLoaded('shift', fn () => $this->shift?->getTranslation('name', app()->getLocale())),
            'employee_id' => $this->employee_id,
            'employee_name' => $this->whenLoaded('employee', fn () => $this->employee?->user?->name),
            'day_of_week' => $this->day_of_week,
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'is_day_off' => $this->is_day_off,
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_to' => $this->effective_to?->toDateString(),
            ...$this->timestamps(),
        ];
    }

    private function holiday(): array
    {
        return [
            'id' => $this->id,
            ...$this->translated('name'),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'is_recurring' => $this->is_recurring,
            ...$this->timestamps(),
        ];
    }

    private function room(): array
    {
        return [
            'id' => $this->id,
            ...$this->translated('name'),
            'type' => $this->type,
            'capacity' => $this->capacity,
            'has_camera' => $this->has_camera,
            'is_active' => $this->is_active,
            'availability_slots_count' => $this->whenCounted('availabilitySlots'),
            ...$this->timestamps(),
        ];
    }

    private function program(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            ...$this->translated('name'),
            ...$this->translated('short_description'),
            ...$this->translated('description'),
            'min_age_months' => $this->min_age_months,
            'max_age_months' => $this->max_age_months,
            'max_children' => $this->max_children,
            'monthly_fee' => $this->monthly_fee,
            'image' => $this->image,
            'icon' => $this->icon,
            'show_on_website' => $this->show_on_website,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'services_count' => $this->whenCounted('services'),
            ...$this->timestamps(),
        ];
    }

    private function service(): array
    {
        return [
            'id' => $this->id,
            'program_id' => $this->program_id,
            'program_name' => $this->whenLoaded('program', fn () => $this->program?->getTranslation('name', app()->getLocale())),
            'specialization_id' => $this->specialization_id,
            'specialization_name' => $this->whenLoaded('specialization', fn () => $this->specialization?->getTranslation('name', app()->getLocale())),
            'code' => $this->code,
            ...$this->translated('name'),
            ...$this->translated('description'),
            'type' => $this->type,
            'duration_minutes' => $this->duration_minutes,
            'price' => $this->price,
            'bookable_by_parent' => $this->bookable_by_parent,
            'requires_approval' => $this->requires_approval,
            'is_active' => $this->is_active,
            ...$this->timestamps(),
        ];
    }

    private function availabilitySlot(): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_name' => $this->whenLoaded('employee', fn () => $this->employee?->user?->name),
            'room_id' => $this->room_id,
            'room_name' => $this->whenLoaded('room', fn () => $this->room?->getTranslation('name', app()->getLocale())),
            'title' => $this->title,
            'allowed_types' => $this->allowed_types,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'capacity' => $this->capacity,
            'bookings_count' => $this->whenCounted('bookings'),
            'status' => $this->status,
            'color' => $this->color,
            ...$this->timestamps(),
        ];
    }
}

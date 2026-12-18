<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/** A consultant with their week and (on show) upcoming days off. @mixin User */
class ConsultantResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'is_consultant' => (bool) $this->is_consultant,
            'is_specialist' => (bool) $this->is_specialist,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'specialization' => $this->whenLoaded('specialization', fn () => $this->specialization ? ['id' => $this->specialization->id, 'name' => $this->specialization->name] : null),
            'hours' => $this->whenLoaded('workingHours', fn () => $this->workingHours->map(fn ($h) => [
                'id' => $h->id,
                'weekday' => $h->weekday,
                'start_time' => substr($h->start_time, 0, 5),
                'end_time' => substr($h->end_time, 0, 5),
            ])->values()),
            'weekly_minutes' => $this->whenLoaded('workingHours', fn () => $this->workingHours->sum(
                fn ($h) => (strtotime($h->end_time) - strtotime($h->start_time)) / 60
            )),
            'upcoming_days_off_count' => $this->when(isset($this->upcoming_days_off_count), fn () => (int) $this->upcoming_days_off_count),
            'days_off' => $this->whenLoaded('daysOff', fn () => $this->daysOff->map(fn ($d) => [
                'id' => $d->id,
                'date' => $d->date->toDateString(),
                'reason' => $d->reason,
            ])->values()),
        ];
    }
}

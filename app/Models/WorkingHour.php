<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One time range in a consultant's week; a day may hold several. */
class WorkingHour extends Model
{
    use LogsActivity;

    protected string $activityModule = 'working_hours';

    public function activityLabel(): string
    {
        return trim(($this->user?->name ?? '').' · '.$this->weekday.' · '.$this->start_time.'–'.$this->end_time);
    }

    protected $fillable = ['user_id', 'weekday', 'start_time', 'end_time'];

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

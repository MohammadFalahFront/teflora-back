<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A date a consultant does not work (leave, holiday): no slots that day. */
class DayOff extends Model
{
    use LogsActivity;

    protected string $activityModule = 'working_hours';

    public function activityLabel(): string
    {
        return trim(($this->user?->name ?? '').' · '.($this->date?->format('Y-m-d') ?? $this->date));
    }

    protected $table = 'days_off';

    protected $fillable = ['user_id', 'date', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

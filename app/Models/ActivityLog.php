<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of «سجل النشاط». */
class ActivityLog extends Model
{
    protected $fillable = [
        'user_id', 'user_name', 'user_type', 'action', 'module', 'subject_type', 'subject_id', 'subject_label',
        'changes', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

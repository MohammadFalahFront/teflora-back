<?php

namespace App\Models;

use App\Enums\SupportMessageStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A parent's message to the center from the portal, and the center's reply. */
class SupportMessage extends Model
{
    use LogsActivity;

    protected string $activityModule = 'support_messages';

    protected $fillable = [
        'reference', 'user_id', 'child_id', 'subject', 'body', 'status',
        'read_at', 'read_by', 'reply', 'replied_at', 'replied_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SupportMessageStatus::class,
            'read_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by')->withTrashed();
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by')->withTrashed();
    }

    public function activityLabel(): string
    {
        return trim(($this->reference ?? '#'.$this->id).' · '.$this->subject);
    }
}

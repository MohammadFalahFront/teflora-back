<?php

namespace App\Models;

use App\Enums\SupportMessageStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message to the center: from a parent in the portal (source portal, answered in the dashboard), or from a
 * visitor on the website's «تواصل معنا» form (source website, no account: reached by WhatsApp or email only).
 */
class SupportMessage extends Model
{
    use LogsActivity;

    protected string $activityModule = 'support_messages';

    protected $fillable = [
        'reference', 'source', 'user_id', 'guest_name', 'guest_phone', 'guest_email', 'ip', 'child_id', 'subject', 'body', 'status',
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

    public const SOURCE_PORTAL = 'portal';

    public const SOURCE_WEBSITE = 'website';

    public function fromWebsite(): bool
    {
        return $this->source === self::SOURCE_WEBSITE;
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

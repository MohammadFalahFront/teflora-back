<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A file on a child's record (medical report, previous assessment...). Stored on the private disk. */
class ChildAttachment extends Model
{
    use LogsActivity;

    protected string $activityModule = 'children';

    protected array $activityHidden = ['path'];

    public function activityLabel(): string
    {
        return (string) ($this->title ?: $this->original_name);
    }

    public const DISK = 'local';

    protected $fillable = ['child_id', 'title', 'path', 'original_name', 'mime_type', 'size', 'uploaded_by'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

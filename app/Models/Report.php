<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Report extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference', 'child_id', 'author_id', 'assessment_id', 'type', 'title', 'content', 'summary',
        'file_path', 'status', 'approved_by', 'approved_at', 'published_at', 'parent_viewed_at',
    ];

    protected function casts(): array
    {
        return ['content' => 'array', 'approved_at' => 'datetime', 'published_at' => 'datetime', 'parent_viewed_at' => 'datetime'];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'author_id');
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

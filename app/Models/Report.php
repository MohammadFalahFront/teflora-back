<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A child's case report: the consultations and assessments picked for it, what was typed on its pages
 * (content) and, once approved, a copy of everything as approved (snapshot), which is what the parent reads.
 */
class Report extends Model
{
    use LogsActivity;

    protected string $activityModule = 'reports';

    protected array $activityHidden = ['content', 'snapshot'];

    protected $fillable = [
        'reference', 'child_id', 'guardian_id', 'status', 'consultation_ids', 'assessment_ids', 'content', 'snapshot',
        'created_by', 'updated_by', 'finalized_by', 'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'consultation_ids' => 'array',
            'assessment_ids' => 'array',
            'content' => 'array',
            'snapshot' => 'array',
            'finalized_at' => 'datetime',
        ];
    }

    public function isFinal(): bool
    {
        return $this->status === ReportStatus::Final;
    }

    /** Approved at least once: the parent has a copy. */
    public function wasSent(): bool
    {
        return $this->snapshot !== null;
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class)->withTrashed();
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}

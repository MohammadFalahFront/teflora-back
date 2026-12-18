<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\Gender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A visitor's short request about their child (طلبات التقييم). */
class VisitorRequest extends Model
{
    use LogsActivity;

    protected string $activityModule = 'visitor_requests';

    protected $fillable = [
        'reference', 'visitor_name', 'phone', 'email', 'child_name', 'child_date_of_birth',
        'child_gender', 'notes', 'contacted_at', 'contacted_by', 'contact_note', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'child_date_of_birth' => 'date',
            'child_gender' => Gender::class,
            'contacted_at' => 'datetime',
        ];
    }

    public function contactedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contacted_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IepGoal extends Model
{
    protected $fillable = [
        'iep_plan_id', 'assessment_domain_id', 'assessment_item_id', 'specialization_id',
        'responsible_employee_id', 'type', 'parent_goal_id', 'goal', 'baseline', 'mastery_criteria',
        'target_percentage', 'target_date', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['target_percentage' => 'integer', 'target_date' => 'date:Y-m-d', 'sort_order' => 'integer'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(IepPlan::class, 'iep_plan_id');
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(AssessmentDomain::class, 'assessment_domain_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(AssessmentItem::class, 'assessment_item_id');
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function responsibleEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'responsible_employee_id');
    }

    public function parentGoal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_goal_id');
    }
}

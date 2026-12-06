<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class AssessmentTool extends Model
{
    use HasTranslations;

    protected $fillable = [
        'code', 'name', 'description', 'version', 'min_age_months', 'max_age_months',
        'default_duration_minutes', 'price', 'color', 'is_active', 'sort_order',
    ];

    public array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return [
            'min_age_months' => 'integer',
            'max_age_months' => 'integer',
            'default_duration_minutes' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class);
    }

    public function ageGroups(): HasMany
    {
        return $this->hasMany(AssessmentAgeGroup::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(AssessmentDomain::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(AssessmentGoal::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    public function scoreOptions(): HasMany
    {
        return $this->hasMany(AssessmentScoreOption::class);
    }
}

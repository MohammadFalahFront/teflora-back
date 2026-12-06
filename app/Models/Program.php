<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Program extends Model
{
    use HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug', 'name', 'short_description', 'description', 'min_age_months',
        'max_age_months', 'max_children', 'monthly_fee', 'image', 'icon',
        'show_on_website', 'is_active', 'sort_order',
    ];

    public array $translatable = ['name', 'short_description', 'description'];

    protected function casts(): array
    {
        return [
            'min_age_months' => 'integer',
            'max_age_months' => 'integer',
            'max_children' => 'integer',
            'monthly_fee' => 'decimal:2',
            'show_on_website' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}

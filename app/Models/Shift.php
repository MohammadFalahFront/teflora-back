<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Shift extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'grace_minutes', 'is_default', 'is_active'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'grace_minutes' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class);
    }
}

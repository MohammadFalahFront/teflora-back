<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Room extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'type', 'capacity', 'has_camera', 'is_active'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'has_camera' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function availabilitySlots(): HasMany
    {
        return $this->hasMany(AvailabilitySlot::class);
    }
}

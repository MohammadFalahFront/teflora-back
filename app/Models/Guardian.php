<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Guardian extends Model
{
    use HasTranslations, SoftDeletes;

    protected $fillable = [
        'user_id', 'full_name', 'national_id', 'nationality', 'gender', 'secondary_phone',
        'occupation', 'workplace', 'city', 'district', 'address', 'latitude', 'longitude',
        'preferred_contact', 'notes',
    ];

    public array $translatable = ['full_name'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Child::class)->withPivot([
            'relationship', 'is_primary', 'can_pickup', 'receives_notifications',
        ])->withTimestamps();
    }
}

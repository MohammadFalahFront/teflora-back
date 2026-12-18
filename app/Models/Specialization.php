<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\SpecializationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * ABA, speech & language, occupational, physical, academic...
 */
class Specialization extends Model
{
    use LogsActivity;

    protected string $activityModule = 'specializations';

    /** @use HasFactory<SpecializationFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = ['code', 'name', 'color', 'is_active'];

    /** JSON {"ar","en"} columns — returned in the current request locale. */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}

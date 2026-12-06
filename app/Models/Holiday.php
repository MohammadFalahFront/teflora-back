<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Holiday extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'start_date', 'end_date', 'is_recurring'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'is_recurring' => 'boolean',
        ];
    }
}

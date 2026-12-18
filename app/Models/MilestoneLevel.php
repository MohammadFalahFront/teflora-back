<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MilestoneLevel extends Model
{
    protected $fillable = ['number', 'name', 'age_from_months', 'age_to_months'];

    public function items(): HasMany
    {
        return $this->hasMany(MilestoneItem::class, 'level_id');
    }
}

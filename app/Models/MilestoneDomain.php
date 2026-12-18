<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A skill area shared by the levels: Mand, Tact, Listener... */
class MilestoneDomain extends Model
{
    protected $fillable = ['name', 'symbol', 'chart_title', 'display_order'];

    public function items(): HasMany
    {
        return $this->hasMany(MilestoneItem::class, 'domain_id');
    }
}

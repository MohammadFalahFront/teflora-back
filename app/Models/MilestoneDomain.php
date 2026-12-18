<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A skill area shared by the levels: Mand, Tact, Listener... */
class MilestoneDomain extends Model
{
    use LogsActivity;

    protected string $activityModule = 'milestone_bank';

    protected $fillable = ['name', 'symbol', 'chart_title', 'display_order'];

    public function items(): HasMany
    {
        return $this->hasMany(MilestoneItem::class, 'domain_id');
    }
}

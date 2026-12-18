<?php

namespace App\Services;

use App\Models\MilestoneItem;
use App\Models\MilestoneLevel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The milestones. The page reads one level at a time, ordered by domain then display order.
 *
 * @extends BaseService<MilestoneItem>
 */
class MilestoneItemService extends BaseService
{
    protected string $model = MilestoneItem::class;

    protected array $with = ['level:id,number,name', 'domain:id,name,symbol,display_order'];

    protected array $filterable = ['level_id', 'domain_id'];

    /** The 3 levels with how many milestones each holds. */
    public function levels(): Collection
    {
        return MilestoneLevel::query()->withCount('items')->orderBy('number')->get();
    }

    /** All milestones of one level, grouped order: domain order, then the milestone's order. */
    public function forLevel(int $levelId): Collection
    {
        return MilestoneItem::query()
            ->with($this->with)
            ->where('level_id', $levelId)
            ->join('milestone_domains', 'milestone_domains.id', '=', 'milestone_items.domain_id')
            ->orderBy('milestone_domains.display_order')
            ->orderBy('milestone_domains.id')
            ->orderBy('milestone_items.display_order')
            ->orderBy('milestone_items.id')
            ->select('milestone_items.*')
            ->get();
    }

    protected function beforeCreate(array $data): array
    {
        $data['wording'] = MilestoneItem::normalizeWording($data['wording'] ?? []);
        $data['display_order'] ??= (int) DB::table('milestone_items')
            ->where('level_id', $data['level_id'])->where('domain_id', $data['domain_id'])->max('display_order') + 1;

        return $data;
    }

    protected function beforeUpdate(Model $model, array $data): array
    {
        if (array_key_exists('wording', $data)) {
            // Send one gender or a few fields: the rest keeps its text.
            $data['wording'] = MilestoneItem::normalizeWording(array_replace_recursive($model->wording ?? [], $data['wording']));
        }

        return $data;
    }
}

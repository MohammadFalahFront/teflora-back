<?php

namespace App\Services;

use App\Exceptions\MilestoneException;
use App\Models\MilestoneDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends BaseService<MilestoneDomain> */
class MilestoneDomainService extends BaseService
{
    protected string $model = MilestoneDomain::class;

    protected array $searchable = ['name', 'symbol'];

    protected string $orderBy = 'display_order';

    protected string $orderDirection = 'asc';

    protected function query(): Builder
    {
        return parent::query()->withCount('items');
    }

    protected function beforeDelete(Model $model): void
    {
        $count = $model->items()->count();
        if ($count > 0) {
            throw MilestoneException::domainInUse($count);
        }
    }
}

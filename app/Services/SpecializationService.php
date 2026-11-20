<?php

namespace App\Services;

use App\Models\Specialization;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Reference module — copy this shape for every new module.
 *
 * @extends BaseService<Specialization>
 */
class SpecializationService extends BaseService
{
    protected string $model = Specialization::class;

    protected array $searchable = ['code', 'name'];

    protected array $filterable = ['is_active'];

    protected string $orderBy = 'code';

    protected string $orderDirection = 'asc';

    /** Active items for dropdowns. */
    public function options(): Collection
    {
        return $this->all(['is_active' => true]);
    }

    protected function beforeCreate(array $data): array
    {
        $data['code'] = Str::upper($data['code']);

        return $data;
    }

    protected function beforeUpdate(Model $model, array $data): array
    {
        if (isset($data['code'])) {
            $data['code'] = Str::upper($data['code']);
        }

        return $data;
    }
}

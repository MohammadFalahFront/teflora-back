<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Base class for every module service.
 *
 * RULE: all business logic, queries and side effects live in services.
 * Controllers only: validated request -> service -> ApiResponse.
 *
 * List parameters (validated by the module's {X}IndexRequest, Q-Zone style):
 *   page, per_page (default 10, max 100)
 *   search                       only when the module needs it
 *   <filter name>=value          one named param per entry of $filterable
 * Filters are agreed per module before it is built. Ordering is fixed per
 * module ($orderBy / $orderDirection) — the API takes no sort params.
 *
 * @template TModel of Model
 */
abstract class BaseService
{
    /** @var class-string<TModel> */
    protected string $model;

    /** Relations always eager loaded (avoid N+1). */
    protected array $with = [];

    /** Relation counts always loaded. */
    protected array $withCount = [];

    /** Columns searched by `search` (translatable json columns work too). */
    protected array $searchable = [];

    /** Named filters: param => column (or a list of names when param = column). */
    protected array $filterable = [];

    /** Fixed list order of the module. */
    protected string $orderBy = 'id';

    protected string $orderDirection = 'desc';

    protected int $defaultPerPage = 10;

    // ---- read ------------------------------------------------------------------

    /** @return LengthAwarePaginator<TModel> */
    public function paginate(array $params = []): LengthAwarePaginator
    {
        return $this->listQuery($params)->paginate(
            perPage: min((int) ($params['per_page'] ?? $this->defaultPerPage), 100),
            page: (int) ($params['page'] ?? 1),
        );
    }

    /** Unpaginated list (dropdowns). @return Collection<int, TModel> */
    public function all(array $params = []): Collection
    {
        return $this->listQuery($params)->get();
    }

    /** @return TModel */
    public function find(int|string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    /** Load what the detail view needs on a route-bound model. @return TModel */
    public function show(Model $model): Model
    {
        return $model->load($this->with)->loadCount($this->withCount);
    }

    // ---- write -----------------------------------------------------------------

    /** @return TModel */
    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $data = $this->beforeCreate($data);
            $model = $this->model::create($data);
            $this->afterCreate($model, $data);

            return $this->show($model->refresh());
        });
    }

    /** @param TModel $model @return TModel */
    public function update(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data) {
            $data = $this->beforeUpdate($model, $data);
            $model->update($data);
            $this->afterUpdate($model, $data);

            return $this->show($model->refresh());
        });
    }

    /** @param TModel $model */
    public function delete(Model $model): void
    {
        DB::transaction(function () use ($model) {
            $this->beforeDelete($model);
            $model->delete();
            $this->afterDelete($model);
        });
    }

    // ---- hooks (override in module services) -----------------------------------

    protected function beforeCreate(array $data): array
    {
        return $data;
    }

    protected function afterCreate(Model $model, array $data): void {}

    protected function beforeUpdate(Model $model, array $data): array
    {
        return $data;
    }

    protected function afterUpdate(Model $model, array $data): void {}

    /** Throw a module ApiException here to block a delete. */
    protected function beforeDelete(Model $model): void {}

    protected function afterDelete(Model $model): void {}

    /** Module-specific filters that are not a plain `column = value` (ranges, relations...). */
    protected function applyCustomFilters(Builder $query, array $params): void {}

    // ---- query building --------------------------------------------------------

    /** @return Builder<TModel> */
    protected function query(): Builder
    {
        return $this->model::query()->with($this->with)->withCount($this->withCount);
    }

    /** @return Builder<TModel> */
    protected function listQuery(array $params): Builder
    {
        $query = $this->query();

        $this->applySearch($query, $params['search'] ?? null);
        $this->applyFilters($query, $params);
        $this->applyCustomFilters($query, $params);
        $this->applyOrder($query);

        return $query;
    }

    protected function applySearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '' || $this->searchable === []) {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            foreach ($this->searchable as $column) {
                $q->orWhere($column, 'like', "%{$term}%");
            }
        });
    }

    protected function applyFilters(Builder $query, array $params): void
    {
        foreach ($this->filterable as $param => $column) {
            if (is_int($param)) {
                $param = $column;
            }

            $value = $params[$param] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            is_array($value) ? $query->whereIn($column, $value) : $query->where($column, $value);
        }
    }

    protected function applyOrder(Builder $query): void
    {
        $query->orderBy($this->orderBy, $this->orderDirection);

        // A non-unique order column must still page deterministically.
        if ($this->orderBy !== 'id') {
            $query->orderBy('id', $this->orderDirection);
        }
    }
}

<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\PermissionRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * «سجل النشاط»: read-only. Search covers the record's name, the person's name and the reference number in the
 * record's name. Filters: user_id, module, action, date_from / date_to (the centre's local days).
 *
 * @extends BaseService<ActivityLog>
 */
class ActivityLogService extends BaseService
{
    public const ACTIONS = ['created', 'updated', 'deleted', 'restored', 'login', 'login_failed', 'logout'];

    protected string $model = ActivityLog::class;

    protected array $searchable = ['subject_label', 'user_name'];

    protected array $filterable = ['user_id', 'module', 'action'];

    protected int $defaultPerPage = 20;

    /** Every module the log may name: the permission modules, plus sign-ins. */
    public static function modules(): array
    {
        return [...array_keys(PermissionRegistry::MODULES), 'auth'];
    }

    /** Whoever appears in the log, for the «المستخدم» filter. */
    public function users(): array
    {
        return User::withTrashed()
            ->whereIn('id', ActivityLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))
            ->orderBy('name')->get(['id', 'name', 'type'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'type' => $u->type->value])->all();
    }

    protected function applyCustomFilters(Builder $query, array $params): void
    {
        $tz = (string) config('booking.timezone');
        if (! empty($params['date_from'])) {
            $query->where('created_at', '>=', CarbonImmutable::parse($params['date_from'], $tz)->startOfDay()->utc());
        }
        if (! empty($params['date_to'])) {
            $query->where('created_at', '<=', CarbonImmutable::parse($params['date_to'], $tz)->endOfDay()->utc());
        }
    }
}

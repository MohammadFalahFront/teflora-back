<?php

namespace App\Services;

use App\Models\User;
use App\Models\VisitorRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Support\StaffNotifier;

/**
 * Visitor requests: saved from the public form, shown in the dashboard,
 * marked (or unmarked) as contacted, or deleted when spam.
 *
 * @extends BaseService<VisitorRequest>
 */
class VisitorRequestService extends BaseService
{
    protected string $model = VisitorRequest::class;

    protected array $with = ['contactedBy:id,name'];

    protected array $searchable = ['visitor_name', 'phone', 'child_name', 'reference'];

    public function submit(array $data, ?string $ip): VisitorRequest
    {
        $request = DB::transaction(function () use ($data, $ip) {
            $request = VisitorRequest::create([...$data, 'ip_address' => $ip]);
            $request->update(['reference' => sprintf('V-%05d', $request->id)]);

            return $request->refresh();
        });
        StaffNotifier::visitorRequest($request);

        return $request;
    }

    public function setContacted(VisitorRequest $request, bool $contacted, ?string $note, User $actor): VisitorRequest
    {
        $request->update($contacted
            ? ['contacted_at' => $request->contacted_at ?? now(), 'contacted_by' => $request->contacted_by ?? $actor->id, 'contact_note' => $note]
            : ['contacted_at' => null, 'contacted_by' => null, 'contact_note' => null]);

        return $this->show($request->refresh());
    }

    /** contacted=1 → followed up; contacted=0 → still waiting. */
    protected function applyCustomFilters(Builder $query, array $params): void
    {
        if (array_key_exists('contacted', $params) && $params['contacted'] !== null) {
            $params['contacted'] ? $query->whereNotNull('contacted_at') : $query->whereNull('contacted_at');
        }
    }
}

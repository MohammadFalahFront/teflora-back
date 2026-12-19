<?php

namespace App\Services;

use App\Enums\ConsultationRequestStatus;
use App\Exceptions\ConsultationException;
use App\Models\Child;
use App\Models\ConsultationRequest;
use App\Models\User;
use App\Notifications\ConsultationRequestReviewed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Support\StaffNotifier;

/**
 * Parents ask for a consultation per child; staff accept or reject it with an optional note,
 * and the parent is told by email and in the portal. Booking the time comes in part 2.
 *
 * @extends BaseService<ConsultationRequest>
 */
class ConsultationRequestService extends BaseService
{
    protected string $model = ConsultationRequest::class;

    protected array $with = [
        'child.guardian:id,name', 'guardian:id,name,email,phone', 'reviewer:id,name',
        'activeAppointment.consultant:id,name', 'pendingAppointmentRequest',
    ];

    protected array $filterable = ['status'];

    /** date_from / date_to: the day the request was sent. */
    protected function applyCustomFilters(Builder $query, array $params): void
    {
        if (! empty($params['date_from'])) {
            $query->whereDate('created_at', '>=', $params['date_from']);
        }
        if (! empty($params['date_to'])) {
            $query->whereDate('created_at', '<=', $params['date_to']);
        }
    }

    /** Every word must match the child's name or file number, the guardian's name or phone, or the reference. */
    protected function applySearch(Builder $query, ?string $term): void
    {
        foreach (preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('reference', 'like', $like)
                    ->orWhereHas('child', fn (Builder $c) => $c->withTrashed()->where(fn ($w) => $w
                        ->where('first_name', 'like', $like)->orWhere('file_no', 'like', $like)))
                    ->orWhereHas('guardian', fn (Builder $g) => $g->withTrashed()->where(fn ($w) => $w
                        ->where('name', 'like', $like)->orWhere('phone', 'like', $like)));
            });
        }
    }

    /** The parent's own requests, newest first. */
    public function forGuardian(User $parent): Collection
    {
        return ConsultationRequest::query()->with(['child.guardian:id,name', 'reviewer:id,name', 'activeAppointment.consultant:id,name', 'pendingAppointmentRequest'])
            ->where('guardian_id', $parent->id)->latest('id')->get();
    }

    public function ensureOwnedBy(ConsultationRequest $request, User $parent): void
    {
        if ($request->guardian_id !== $parent->id) {
            throw (new ModelNotFoundException)->setModel(ConsultationRequest::class, [$request->id]);
        }
    }

    public function submit(Child $child, User $parent, array $data): ConsultationRequest
    {
        $request = DB::transaction(function () use ($child, $parent, $data) {
            // Lock the child's row so two quick submits cannot both pass the check.
            Child::whereKey($child->id)->lockForUpdate()->first();

            $open = ConsultationRequest::where('child_id', $child->id)
                ->whereIn('status', ConsultationRequestStatus::open())->first();
            if ($open) {
                throw ConsultationException::openRequestExists($open->id);
            }

            $request = ConsultationRequest::create([
                ...$data,
                'child_id' => $child->id,
                'guardian_id' => $parent->id,
                'status' => ConsultationRequestStatus::Pending,
            ]);
            $request->update(['reference' => sprintf('R-%05d', $request->id)]);

            return $this->show($request->refresh());
        });
        StaffNotifier::consultationRequest($request);

        return $request;
    }

    public function review(ConsultationRequest $request, ConsultationRequestStatus $decision, ?string $note, User $actor): ConsultationRequest
    {
        $request = DB::transaction(function () use ($request, $decision, $note, $actor) {
            $locked = ConsultationRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== ConsultationRequestStatus::Pending) {
                throw ConsultationException::alreadyReviewed($locked->status->value);
            }

            $locked->update([
                'status' => $decision,
                'review_note' => $note,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            return $this->show($locked);
        });

        // The decision stands even if the email cannot be sent; the failure goes to the log.
        try {
            $request->guardian?->notify(new ConsultationRequestReviewed($request));
        } catch (Throwable $e) {
            report($e);
        }

        return $request;
    }
}

<?php

namespace App\Services;

use App\Enums\ConsultationRequestStatus;
use App\Exceptions\BookingException;
use App\Models\AppointmentRequest;
use App\Models\ConsultationRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Support\StaffNotifier;

/**
 * Custom-time requests: no free slot suits the parent, so they write when they can come;
 * staff then assign a consultant and time (AppointmentService::scheduleCustom).
 *
 * @extends BaseService<AppointmentRequest>
 */
class AppointmentRequestService extends BaseService
{
    protected string $model = AppointmentRequest::class;

    protected array $with = [
        'child.guardian:id,name', 'guardian:id,name,email,phone', 'consultationRequest:id,reference,main_concern',
        'appointment.consultant:id,name', 'handler:id,name',
    ];

    protected array $filterable = ['status'];

    protected function applySearch(Builder $query, ?string $term): void
    {
        foreach (preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('reference', 'like', $like)
                ->orWhereHas('child', fn (Builder $c) => $c->withTrashed()->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('file_no', 'like', $like)))
                ->orWhereHas('guardian', fn (Builder $g) => $g->withTrashed()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))));
        }
    }

    public function show(Model $model): Model
    {
        return $model->load($this->with);
    }

    public function submit(ConsultationRequest $request, string $preferredTimes): AppointmentRequest
    {
        $custom = DB::transaction(function () use ($request, $preferredTimes) {
            $request = ConsultationRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($request->status !== ConsultationRequestStatus::Accepted) {
                throw BookingException::notBookable($request->status->value);
            }
            $open = AppointmentRequest::where('consultation_request_id', $request->id)->where('status', AppointmentRequest::PENDING)->first();
            if ($open) {
                throw BookingException::customRequestExists($open->id);
            }

            $custom = AppointmentRequest::create([
                'consultation_request_id' => $request->id,
                'child_id' => $request->child_id,
                'guardian_id' => $request->guardian_id,
                'preferred_times' => $preferredTimes,
                'status' => AppointmentRequest::PENDING,
            ]);
            $custom->update(['reference' => sprintf('T-%05d', $custom->id)]);

            return $this->show($custom->refresh());
        });
        StaffNotifier::appointmentRequest($custom);

        return $custom;
    }

    public function ensureOwnedBy(ConsultationRequest $request, User $parent): void
    {
        app(ConsultationRequestService::class)->ensureOwnedBy($request, $parent);
    }
}

<?php

namespace App\Services;

use App\Exceptions\FamilyException;
use App\Models\Child;
use App\Models\ChildAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Children and their attachments. Staff manage every child; a parent (portal)
 * only ever reaches their own children through ofGuardian().
 *
 * @extends BaseService<Child>
 */
class ChildService extends BaseService
{
    public const MAX_ATTACHMENTS = 10;

    protected string $model = Child::class;

    protected array $with = ['guardian:id,name,email,phone'];

    protected array $withCount = ['attachments'];

    protected array $searchable = ['first_name', 'file_no', 'national_id'];

    /** Every word must match the child's first name, file number or national id, or the guardian's name or phone. */
    protected function applySearch(Builder $query, ?string $term): void
    {
        foreach (preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('first_name', 'like', $like)->orWhere('file_no', 'like', $like)->orWhere('national_id', 'like', $like)
                ->orWhereHas('guardian', fn (Builder $g) => $g->where('name', 'like', $like)->orWhere('phone', 'like', $like)));
        }
    }

    protected array $filterable = ['gender', 'guardian_id'];

    /** @param  Child  $child */
    public function show(Model $child): Child
    {
        return $child->load(['guardian:id,name,email,phone', 'creator:id,name', 'attachments.uploader:id,name'])
            ->loadCount('attachments');
    }

    /**
     * Everything about the child: files, consultation requests, appointments, assessments and reports
     * (staff see every report; the parent only approved ones).
     */
    public function profile(Child $child, bool $staff = false): Child
    {
        return $this->show($child)->load([
            'reports' => fn ($q) => $q->with(['creator:id,name', 'finalizer:id,name'])->when(! $staff, fn ($r) => $r->whereNotNull('snapshot')),
            'consultationRequests.activeAppointment.consultant:id,name',
            'consultationRequests.pendingAppointmentRequest',
            'consultationRequests.reviewer:id,name',
            'appointments.consultant:id,name',
            'appointments.consultation',
            'assessments.specialist:id,name',
            'assessments.levels.level:id,number,name',
            'assessments.consultation.appointment:id,reference',
            'assessments.consultation.consultant:id,name',
            'appointments.consultationRequest:id,reference',
        ]);
    }

    public function createChild(array $data, User $actor): Child
    {
        return DB::transaction(function () use ($data, $actor) {
            $child = Child::create([...$data, 'created_by' => $actor->id]);
            $child->update(['file_no' => sprintf('C-%05d', $child->id)]);

            return $this->show($child->refresh());
        });
    }

    /** The portal's list: the parent's own children, newest first. */
    public function forGuardian(User $guardian)
    {
        return $this->query()->ofGuardian($guardian)->orderByDesc('id')->get();
    }

    /** A parent may only reach their own child; anything else looks like it does not exist. */
    public function ensureOwnedBy(Child $child, User $guardian): Child
    {
        if ($child->guardian_id !== $guardian->id) {
            throw (new ModelNotFoundException)->setModel(Child::class, [$child->id]);
        }

        return $child;
    }

    public function addAttachment(Child $child, UploadedFile $file, ?string $title, User $actor): ChildAttachment
    {
        return DB::transaction(function () use ($child, $file, $title, $actor) {
            // Lock the child row so two uploads at once cannot pass the limit together.
            Child::whereKey($child->id)->lockForUpdate()->first();
            if ($child->attachments()->count() >= self::MAX_ATTACHMENTS) {
                throw FamilyException::attachmentsLimit(self::MAX_ATTACHMENTS);
            }

            $path = $file->store("children/{$child->id}", ChildAttachment::DISK);

            return $child->attachments()->create([
                'title' => $title,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
                'uploaded_by' => $actor->id,
            ])->load('uploader:id,name');
        });
    }

    public function deleteAttachment(ChildAttachment $attachment): void
    {
        $attachment->delete();
        Storage::disk(ChildAttachment::DISK)->delete($attachment->path);
    }

    public function downloadAttachment(ChildAttachment $attachment): StreamedResponse
    {
        return Storage::disk(ChildAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }
}

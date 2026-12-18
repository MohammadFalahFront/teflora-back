<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Exceptions\ReportException;
use App\Models\Assessment;
use App\Models\Child;
use App\Models\Consultation;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Case reports, as Sawa makes them: staff pick a child and which of its finished consultations and assessments
 * the report covers. The report opens as A4 pages filled from them; the highlighted parts are typed in
 * (content). "Final" locks it, keeps a copy of everything as approved (snapshot) and sends it to the parent;
 * unlocking lets it be edited again while the parent keeps the last approved copy until it is approved again.
 *
 * @extends BaseService<Report>
 */
class ReportService extends BaseService
{
    protected string $model = Report::class;

    protected array $with = ['child.guardian:id,name', 'creator:id,name', 'updater:id,name', 'finalizer:id,name'];

    protected array $filterable = ['status', 'created_by'];

    public function __construct(
        private readonly AssessmentService $assessments,
        private readonly SignatureService $signatures,
    ) {}

    // ---- Lists ----------------------------------------------------------------

    protected function applySearch(Builder $query, ?string $term): void
    {
        foreach ($this->words($term) as $like) {
            $query->where(fn (Builder $q) => $q
                ->where('reference', 'like', $like)
                ->orWhereHas('child', fn (Builder $c) => $c->withTrashed()->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('file_no', 'like', $like)))
                ->orWhereHas('guardian', fn (Builder $g) => $g->withTrashed()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))));
        }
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

    /** The employees who wrote reports: the options of the "written by" filter. */
    public function authors(): array
    {
        return User::query()->whereIn('id', Report::query()->whereNotNull('created_by')->distinct()->pluck('created_by'))
            ->orderBy('name')->get(['id', 'name'])->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])->all();
    }

    /** Children with something to report: a finished consultation or an assessment with a level done. */
    public function children(array $params): LengthAwarePaginator
    {
        $query = Child::query()
            ->with('guardian:id,name,phone')
            ->withCount('reports')
            ->where(fn (Builder $q) => $q
                ->whereHas('consultations', fn ($c) => $c->whereNotNull('finished_at'))
                ->orWhereHas('assessments', fn ($a) => $a->whereHas('levels')))
            ->latest('id');
        foreach ($this->words($params['search'] ?? null) as $like) {
            $query->where(fn (Builder $q) => $q
                ->where('first_name', 'like', $like)->orWhere('file_no', 'like', $like)
                ->orWhereHas('guardian', fn (Builder $g) => $g->withTrashed()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))));
        }

        return $query->paginate(min((int) ($params['per_page'] ?? $this->defaultPerPage), 100));
    }

    /** What a new report of the child can cover (newest first), and its reports so far. */
    public function sources(Child $child): array
    {
        $consultations = Consultation::query()
            ->with(['consultant:id,name', 'appointment:id,reference,starts_at'])
            ->where('child_id', $child->id)
            ->whereNotNull('finished_at')
            ->latest('finished_at')
            ->get()
            ->map(fn (Consultation $c) => [
                'id' => $c->id,
                'reference' => $c->appointment?->reference,
                'date' => $c->appointment?->localStart()->toDateString(),
                'consultant' => $c->consultant ? ['id' => $c->consultant->id, 'name' => $c->consultant->name] : null,
                'needs_assessment' => $c->needs_assessment,
            ])->all();

        $assessments = Assessment::query()
            ->with(['specialist:id,name', 'levels.level:id,number,name'])
            ->where('child_id', $child->id)
            ->whereHas('levels')
            ->latest('starts_at')
            ->get()
            ->map(fn (Assessment $a) => [
                'id' => $a->id,
                'reference' => $a->reference,
                'date' => $a->localStart()->toDateString(),
                'status' => $a->status->value,
                'color' => $a->color,
                'specialist' => $a->specialist ? ['id' => $a->specialist->id, 'name' => $a->specialist->name] : null,
                'levels_done' => $a->levels->sortBy(fn ($l) => $l->level?->number)->map(fn ($l) => [
                    'id' => $l->level_id, 'number' => $l->level?->number, 'name' => $l->level?->name,
                ])->values()->all(),
            ])->all();

        $reports = Report::query()->with($this->with)->where('child_id', $child->id)->latest('id')->get();

        return compact('consultations', 'assessments', 'reports');
    }

    // ---- One report -----------------------------------------------------------------

    public function createReport(Child $child, array $consultationIds, array $assessmentIds, User $actor): Report
    {
        $cIds = $this->ids($consultationIds);
        $aIds = $this->ids($assessmentIds);
        if (! $cIds && ! $aIds) {
            throw ReportException::nothingPicked();
        }
        $validC = Consultation::where('child_id', $child->id)->whereNotNull('finished_at')->whereIn('id', $cIds)->pluck('id')->all();
        $validA = Assessment::where('child_id', $child->id)->whereHas('levels')->whereIn('id', $aIds)->pluck('id')->all();
        $badC = array_diff($cIds, $validC);
        $badA = array_diff($aIds, $validA);
        if ($badC || $badA) {
            throw ReportException::badItems($badC, $badA);
        }

        return DB::transaction(function () use ($child, $cIds, $aIds, $actor) {
            $report = Report::create([
                'child_id' => $child->id,
                'guardian_id' => $child->guardian_id,
                'status' => ReportStatus::Draft,
                'consultation_ids' => $cIds,
                'assessment_ids' => $aIds,
                'content' => [],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $report->update(['reference' => sprintf('RP-%05d', $report->id), 'content' => $this->defaults($this->data($report))]);

            return $this->show($report->refresh());
        });
    }

    /**
     * The report page: what it covers (live while a draft, the approved copy once final), what was typed,
     * and what the user may do with it.
     */
    public function payload(Report $report, User $user): array
    {
        $report = $this->show($report);
        $approved = $report->isFinal() && $report->wasSent();

        return [
            'report' => $report,
            'data' => $approved ? $report->snapshot['data'] : $this->data($report),
            'content' => $approved ? $report->snapshot['content'] : $report->content,
            'can' => $this->abilities($report, $user),
        ];
    }

    public function abilities(Report $report, User $user): array
    {
        $draft = ! $report->isFinal();

        return [
            'update' => $draft && $user->can('reports.update'),
            'finalize' => $draft && $user->can('reports.finalize'),
            'unlock' => ! $draft && $user->can('reports.finalize'),
            'delete' => $draft && ! $report->wasSent() && $user->can('reports.delete'),
        ];
    }

    /** Saves what was typed on the pages (only while a draft). */
    public function saveContent(Report $report, array $content, User $actor): Report
    {
        if ($report->isFinal()) {
            throw ReportException::locked();
        }
        $report->update(['content' => $this->clean($report, $content), 'updated_by' => $actor->id]);

        return $this->show($report->refresh());
    }

    /** Locks the report, keeps the approved copy and sends it to the parent (again, if it was sent before). */
    public function finalize(Report $report, User $actor): Report
    {
        if ($report->isFinal()) {
            throw ReportException::locked();
        }
        $resent = $report->wasSent();
        $report->update([
            'status' => ReportStatus::Final,
            'snapshot' => ['data' => $this->data($report), 'content' => $report->content],
            'finalized_by' => $actor->id,
            'finalized_at' => now(),
            'updated_by' => $actor->id,
        ]);

        return $this->notify($report, $resent ? 'updated' : 'ready');
    }

    /** Back to a draft to edit it; the parent keeps the last approved copy meanwhile. */
    public function unlock(Report $report, User $actor): Report
    {
        if (! $report->isFinal()) {
            throw ReportException::notFinal();
        }
        $report->update(['status' => ReportStatus::Draft, 'updated_by' => $actor->id]);

        return $this->show($report->refresh());
    }

    protected function beforeDelete(Model $model): void
    {
        /** @var Report $model */
        if ($model->isFinal()) {
            throw ReportException::locked();
        }
        if ($model->wasSent()) {
            throw ReportException::alreadySent();
        }
    }

    // ---- What the report shows ----------------------------------------------------------

    /** Everything the pages are filled from, read now. */
    public function data(Report $report): array
    {
        $child = Child::withTrashed()->with('guardian:id,name,email,phone')->find($report->child_id);
        $consultations = Consultation::query()
            ->with(['consultant.specialization', 'appointment.consultationRequest'])
            ->whereIn('id', $report->consultation_ids ?? [])
            ->whereNotNull('finished_at')
            ->orderBy('finished_at')
            ->get();
        $assessments = Assessment::query()
            ->with(['specialist.specialization', 'child'])
            ->whereIn('id', $report->assessment_ids ?? [])
            ->orderBy('starts_at')
            ->get();

        $people = $consultations->pluck('consultant')->merge($assessments->pluck('specialist'))->filter()->unique('id')->values();

        return [
            'child' => $child ? [
                'id' => $child->id,
                'file_no' => $child->file_no,
                'full_name' => $child->fullName(),
                'first_name' => $child->first_name,
                'gender' => $child->gender->value,
                'date_of_birth' => $child->date_of_birth->toDateString(),
                'age_months' => (int) $child->date_of_birth->diffInMonths(now()),
                'birth_place' => $child->birth_place,
                'national_id' => $child->national_id,
                'nationality' => $child->nationality,
                'address' => $child->address,
            ] : null,
            'guardian' => $child?->guardian ? [
                'id' => $child->guardian->id,
                'name' => $child->guardian->name,
                'email' => $child->guardian->email,
                'phone' => $child->guardian->phone,
            ] : null,
            'consultations' => $consultations->map(function (Consultation $c) {
                $request = $c->appointment?->consultationRequest;

                return [
                    'id' => $c->id,
                    'appointment_id' => $c->appointment_id,
                    'reference' => $c->appointment?->reference,
                    'date' => $c->appointment?->localStart()->toDateString(),
                    'consultant' => $this->person($c->consultant),
                    'request' => $request ? [
                        'reference' => $request->reference,
                        'main_concern' => $request->main_concern,
                        'noticed_since' => $request->noticed_since,
                        'previous_diagnosis' => $request->previous_diagnosis,
                        'expectations' => $request->expectations,
                    ] : null,
                    'health' => $c->health,
                    'consultant_recommendations' => $c->consultant_recommendations,
                    'home_recommendations' => array_values(array_filter($c->home_recommendations ?? [], fn ($line) => filled($line))),
                    'notes' => $c->notes,
                    'needs_assessment' => $c->needs_assessment,
                    'assessment_note' => $c->assessment_note,
                ];
            })->all(),
            'assessments' => $assessments->map(fn (Assessment $a) => [
                'id' => $a->id,
                'reference' => $a->reference,
                'date' => $a->localStart()->toDateString(),
                'status' => $a->status->value,
                'mode' => $a->mode,
                'color' => $a->color,
                'specialist' => $this->person($a->specialist),
                'remaining_levels' => $this->assessments->remainingLevels($a),
                'levels' => $this->assessments->result($a)['levels'],
            ])->all(),
            // The consultants and specialists, with their signatures for the team table.
            'people' => $people->map(fn (User $user) => [...$this->person($user), 'signature' => $this->signatures->dataUrl($user)])->all(),
        ];
    }

    /** The pages' typed parts as they start: copied from the consultations and assessments. */
    private function defaults(array $data): array
    {
        $team = collect($data['consultations'])->pluck('consultant')->filter()
            ->map(fn ($p) => [...$p, 'role' => __('messages.reports.role_consultant')])
            ->merge(collect($data['assessments'])->pluck('specialist')->filter()->map(fn ($p) => [...$p, 'role' => __('messages.reports.role_specialist')]))
            ->unique('id')
            ->map(fn ($p) => ['user_id' => $p['id'], 'name' => $p['name'], 'role' => $p['role'], 'specialty' => (string) ($p['specialization'] ?? '')])
            ->values()->all();

        return [
            'case_description' => (string) (collect($data['consultations'])->last()['request']['main_concern'] ?? ''),
            'consultations' => collect($data['consultations'])->mapWithKeys(fn ($c) => [$c['id'] => [
                'health' => (string) $c['health'],
                'consultant_recommendations' => (string) $c['consultant_recommendations'],
                'home_recommendations' => $c['home_recommendations'],
                'notes' => (string) $c['notes'],
            ]])->all(),
            'assessments' => collect($data['assessments'])->mapWithKeys(fn ($a) => [$a['id'] => [
                'hidden_levels' => [],
                'summary' => collect($a['levels'])->mapWithKeys(fn ($level) => [$level['id'] => $level['summary']])->all(),
            ]])->all(),
            'conclusion' => '',
            'team' => $team,
        ];
    }

    /** Keeps only the parts of this report, in their shape. */
    private function clean(Report $report, array $content): array
    {
        $text = fn ($value) => is_scalar($value) ? (string) $value : '';
        $lines = fn ($value) => array_values(array_map($text, is_array($value) ? $value : []));

        $consultations = [];
        foreach ($report->consultation_ids ?? [] as $id) {
            $part = $content['consultations'][$id] ?? $content['consultations'][(string) $id] ?? null;
            if (is_array($part)) {
                $consultations[$id] = [
                    'health' => $text($part['health'] ?? ''),
                    'consultant_recommendations' => $text($part['consultant_recommendations'] ?? ''),
                    'home_recommendations' => $lines($part['home_recommendations'] ?? []),
                    'notes' => $text($part['notes'] ?? ''),
                ];
            }
        }

        $assessments = [];
        foreach ($report->assessment_ids ?? [] as $id) {
            $part = $content['assessments'][$id] ?? $content['assessments'][(string) $id] ?? null;
            if (! is_array($part)) {
                continue;
            }
            $summary = [];
            foreach (is_array($part['summary'] ?? null) ? $part['summary'] : [] as $levelId => $rows) {
                $summary[(int) $levelId] = array_values(array_map(fn ($row) => [
                    'symbol' => $text($row['symbol'] ?? ''),
                    'name' => $text($row['name'] ?? ''),
                    'strengths' => $lines($row['strengths'] ?? []),
                    'weaknesses' => $lines($row['weaknesses'] ?? []),
                    'practice' => $lines($row['practice'] ?? []),
                ], array_filter(is_array($rows) ? $rows : [], 'is_array')));
            }
            $assessments[$id] = [
                'hidden_levels' => array_values(array_unique(array_map('intval', is_array($part['hidden_levels'] ?? null) ? $part['hidden_levels'] : []))),
                'summary' => $summary,
            ];
        }

        return [
            'case_description' => $text($content['case_description'] ?? ''),
            'consultations' => $consultations,
            'assessments' => $assessments,
            'conclusion' => $text($content['conclusion'] ?? ''),
            'team' => array_values(array_map(fn ($row) => [
                'user_id' => isset($row['user_id']) && is_numeric($row['user_id']) ? (int) $row['user_id'] : null,
                'name' => $text($row['name'] ?? ''),
                'role' => $text($row['role'] ?? ''),
                'specialty' => $text($row['specialty'] ?? ''),
            ], array_filter(is_array($content['team'] ?? null) ? $content['team'] : [], 'is_array'))),
        ];
    }

    // ---- Parent -------------------------------------------------------------------

    /** The parent's approved reports, last approved first. */
    public function forGuardian(User $parent): Collection
    {
        return Report::query()->with($this->with)->where('guardian_id', $parent->id)->whereNotNull('snapshot')->latest('finalized_at')->get();
    }

    /** The parent reads the last approved copy. */
    public function forParent(Report $report, User $parent): array
    {
        if ($report->guardian_id !== $parent->id || ! $report->wasSent()) {
            throw (new ModelNotFoundException)->setModel(Report::class, [$report->id]);
        }

        return ['report' => $this->show($report), 'data' => $report->snapshot['data'], 'content' => $report->snapshot['content']];
    }

    // ---- Internals ----------------------------------------------------------------

    private function person(?User $user): ?array
    {
        return $user ? [
            'id' => $user->id,
            'name' => $user->name,
            'specialization' => $user->specialization?->getTranslation('name', app()->getLocale()),
        ] : null;
    }

    /** @return list<int> */
    private function ids(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    /** @return list<string> one LIKE pattern per word */
    private function words(?string $term): array
    {
        return array_map(fn ($word) => '%'.addcslashes($word, '%_\\').'%', preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY));
    }

    /** The change stands even if the email cannot be sent; the failure goes to the log. */
    private function notify(Report $report, string $kind): Report
    {
        $report = $this->show($report->refresh());
        try {
            $report->guardian?->notify(new ReportNotification($report, $kind));
        } catch (Throwable $e) {
            report($e);
        }

        return $report;
    }
}

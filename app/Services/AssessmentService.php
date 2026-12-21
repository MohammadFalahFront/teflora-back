<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Exceptions\AssessmentException;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentLevel;
use App\Models\Child;
use App\Models\Consultation;
use App\Models\MilestoneDomain;
use App\Models\MilestoneItem;
use App\Models\MilestoneLevel;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AssessmentNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Milestone assessments, as Sawa runs them.
 *
 * Booking: staff book a specialist and a time for a child (usually one a consultant marked "needs assessment");
 * they may move, postpone, cancel or transfer it. Conducting: the specialist opens it from 30 minutes before,
 * picks "new" (every question) or "continue" (the child's last assessment: its 1s are carried over, its ½s can
 * only stay ½ or be completed) and a color, answers one or more levels, then ends the sitting. With levels left
 * they close it ("finished") or keep it "incomplete" to continue later, also by another specialist.
 * Each answer keeps its box's lower / upper colors, so the chart shows every assessment's part.
 *
 * @extends BaseService<Assessment>
 */
class AssessmentService extends BaseService
{
    public const VIEW_ALL = 'assessments.view_all';

    public const UPDATE = 'assessments.update';

    protected string $model = Assessment::class;

    protected array $with = ['child.guardian:id,name', 'guardian:id,name,email,phone', 'specialist:id,name', 'levels.level:id,number,name', 'paidBy:id,name'];

    protected array $filterable = ['status', 'specialist_id'];

    protected string $orderBy = 'starts_at';

    protected string $orderDirection = 'asc';

    public function __construct(private readonly SlotService $slots) {}

    // ---- Lists ----------------------------------------------------------------

    public function canViewAll(User $user): bool
    {
        return $user->can(self::VIEW_ALL);
    }

    /** Everyone's with "view all", otherwise a specialist's own. */
    public function listFor(User $user, array $params): LengthAwarePaginator
    {
        if (! $this->canViewAll($user)) {
            if (! $user->is_specialist) {
                throw AssessmentException::noAccess();
            }
            $params['specialist_id'] = $user->id;
        }

        return $this->paginate($params);
    }

    protected function applySearch(Builder $query, ?string $term): void
    {
        $this->searchChild($query, $term, true);
    }

    protected function applyCustomFilters(Builder $query, array $params): void
    {
        $tz = $this->slots->tz();
        if (! empty($params['with_result'])) {
            $query->whereHas('levels');
        }
        if (! empty($params['date_from'])) {
            $query->where('starts_at', '>=', CarbonImmutable::parse($params['date_from'], $tz)->startOfDay()->utc());
        }
        if (! empty($params['date_to'])) {
            $query->where('starts_at', '<=', CarbonImmutable::parse($params['date_to'], $tz)->endOfDay()->utc());
        }
    }

    /** Every word must match the reference, the child's first name or file number, or the guardian's name or phone. */
    private function searchChild(Builder $query, ?string $term, bool $withReference): void
    {
        foreach (preg_split('/\s+/u', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->when($withReference, fn ($r) => $r->where('reference', 'like', $like))
                ->orWhereHas('child', fn (Builder $c) => $c->withTrashed()->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('file_no', 'like', $like)))
                ->orWhereHas('child.guardian', fn (Builder $g) => $g->withTrashed()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))));
        }
    }

    /**
     * Children a consultant marked "needs assessment" whose assessment is not booked yet (a cancelled one
     * does not count), oldest first.
     */
    public function waiting(array $params): LengthAwarePaginator
    {
        $query = Consultation::query()
            ->with(['child.guardian:id,name,phone', 'consultant:id,name', 'appointment:id,reference'])
            ->whereNotNull('finished_at')
            ->where('needs_assessment', true)
            ->whereDoesntHave('assessments', fn ($q) => $q->where('status', '!=', AssessmentStatus::Cancelled->value))
            ->whereDoesntHave('child.assessments', fn ($q) => $q->whereIn('status', AssessmentStatus::open()))
            ->orderBy('finished_at');
        $this->searchChild($query, $params['search'] ?? null, false);

        return $query->paginate((int) ($params['per_page'] ?? $this->defaultPerPage));
    }

    public function ensureCanView(Assessment $assessment, User $user): void
    {
        if ($this->canViewAll($user) || $user->can(self::UPDATE)) {
            return;
        }
        if (! $user->is_specialist) {
            throw AssessmentException::noAccess();
        }
        if ($assessment->specialist_id !== $user->id) {
            throw AssessmentException::notYours();
        }
    }

    public function show(Model $model): Model
    {
        return $model->load([...$this->with, 'consultation.consultant:id,name', 'consultation.appointment:id,reference', 'statusChangedBy:id,name', 'basedOn:id,reference,color,starts_at']);
    }

    /** What the user may do with the assessment now. */
    public function abilities(Assessment $assessment, User $user): array
    {
        $own = $user->is_specialist && $assessment->specialist_id === $user->id;
        $staff = $user->can(self::UPDATE);
        $status = $assessment->status;
        $open = in_array($status, [AssessmentStatus::Scheduled, AssessmentStatus::Postponed], true);

        return [
            'start' => $own && $status === AssessmentStatus::Scheduled,
            'resume' => $own && $status === AssessmentStatus::Incomplete,
            'answer' => $own && $status === AssessmentStatus::InProgress,
            'missed' => ($own || $staff) && $status === AssessmentStatus::Scheduled && $assessment->starts_at->isPast(),
            'reschedule' => $staff && $open,
            'postpone' => $staff && $status === AssessmentStatus::Scheduled,
            'cancel' => $staff && $open,
            'transfer' => $staff && ($open || $status === AssessmentStatus::Incomplete),
            'result' => $assessment->levels->isNotEmpty(),
            'payment' => $user->can('assessments.payment') && $status !== AssessmentStatus::Cancelled,
            'start_from' => $status === AssessmentStatus::Scheduled
                ? $assessment->starts_at->subMinutes((int) config('booking.start_early_minutes'))->toIso8601String() : null,
            // early / late / on_time: it may start any time, but the page warns when it is off its time.
            'timing' => $status === AssessmentStatus::Scheduled ? $this->timing($assessment) : null,
        ];
    }

    /** The levels not done yet. @return list<array{id: int, number: int, name: string}> */
    public function remainingLevels(Assessment $assessment): array
    {
        return MilestoneLevel::whereNotIn('id', $assessment->levels()->pluck('level_id'))->orderBy('number')
            ->get(['id', 'number', 'name'])->map(fn (MilestoneLevel $level) => $level->only(['id', 'number', 'name']))->all();
    }

    /** For the start panel: may the child's last assessment be continued, and which colors are free. */
    public function startOptions(Assessment $assessment): array
    {
        $last = $this->lastAssessed($assessment);

        return [
            'colors' => config('booking.assessment_colors'),
            'last' => $last ? [
                'id' => $last->id,
                'reference' => $last->reference,
                'date' => $last->localStart()->toDateString(),
                'color' => $last->color,
            ] : null,
        ];
    }

    // ---- Booking (staff) ----------------------------------------------------------

    public function book(array $data, User $actor): Assessment
    {
        $assessment = DB::transaction(function () use ($data, $actor) {
            $child = Child::whereKey($data['child_id'])->lockForUpdate()->firstOrFail();
            $consultationId = $data['consultation_id'] ?? null;
            if ($consultationId && Consultation::whereKey($consultationId)->value('child_id') !== $child->id) {
                throw AssessmentException::consultationMismatch();
            }
            $open = Assessment::where('child_id', $child->id)->whereIn('status', AssessmentStatus::open())->value('id');
            if ($open) {
                throw AssessmentException::openExists($open);
            }

            $start = $this->slots->parseLocal($data['starts_at']);
            $this->ensureSlot((int) $data['specialist_id'], $start, null);
            $assessment = Assessment::create([
                'child_id' => $child->id,
                'guardian_id' => $child->guardian_id,
                'consultation_id' => $consultationId,
                'specialist_id' => (int) $data['specialist_id'],
                'starts_at' => $start->utc(),
                'ends_at' => $start->utc()->addMinutes($this->minutes()),
                'status' => AssessmentStatus::Scheduled,
                'booked_by' => $actor->id,
                // The given fee, or the one of the settings as it is now; changing those later does not touch booked assessments.
                'fee' => array_key_exists('fee', $data) ? $data['fee'] : Setting::get('booking.assessment_fee'),
                'currency' => Setting::get('booking.currency', 'JOD'),
            ]);
            $assessment->update(['reference' => sprintf('M-%05d', $assessment->id)]);

            return $assessment;
        });

        return $this->notify($assessment, 'booked');
    }

    public function reschedule(Assessment $assessment, string $startsAt, ?int $specialistId, User $actor): Assessment
    {
        $assessment = DB::transaction(function () use ($assessment, $startsAt, $specialistId, $actor) {
            $assessment = $this->locked($assessment);
            $this->ensureStatus($assessment, [AssessmentStatus::Scheduled, AssessmentStatus::Postponed]);
            $specialistId ??= $assessment->specialist_id;
            $start = $this->slots->parseLocal($startsAt);
            $this->ensureSlot($specialistId, $start, $assessment->id);
            $assessment->update([
                'specialist_id' => $specialistId,
                'starts_at' => $start->utc(),
                'ends_at' => $start->utc()->addMinutes($this->minutes()),
                'status' => AssessmentStatus::Scheduled,
                'status_reason' => null,
                'reschedule_count' => $assessment->reschedule_count + 1,
                'reminder_sent_at' => null,
                'status_changed_by' => $actor->id,
                'status_changed_at' => now(),
            ]);

            return $assessment;
        });

        return $this->notify($assessment, 'rescheduled');
    }

    public function postpone(Assessment $assessment, ?string $reason, User $actor): Assessment
    {
        return $this->notify($this->setStatus($assessment, [AssessmentStatus::Scheduled], AssessmentStatus::Postponed, $reason, $actor), 'postponed');
    }

    public function cancel(Assessment $assessment, string $reason, User $actor): Assessment
    {
        return $this->notify($this->setStatus($assessment, [AssessmentStatus::Scheduled, AssessmentStatus::Postponed], AssessmentStatus::Cancelled, $reason, $actor), 'cancelled');
    }

    /** The family did not come: by the specialist or by staff, only after the start time. */
    public function markMissed(Assessment $assessment, ?string $note, User $actor): Assessment
    {
        if ($assessment->specialist_id !== $actor->id && ! $actor->can(self::UPDATE)) {
            throw AssessmentException::notYours();
        }
        if ($assessment->starts_at->isFuture()) {
            throw AssessmentException::notStartedYet();
        }

        return $this->notify($this->setStatus($assessment, [AssessmentStatus::Scheduled], AssessmentStatus::Missed, $note, $actor), 'missed');
    }

    /** Another specialist takes it over (an incomplete one is continued by them). */
    public function transfer(Assessment $assessment, int $specialistId, User $actor): Assessment
    {
        DB::transaction(function () use ($assessment, $specialistId, $actor) {
            $assessment = $this->locked($assessment);
            $this->ensureStatus($assessment, [AssessmentStatus::Scheduled, AssessmentStatus::Postponed, AssessmentStatus::Incomplete]);
            if ($assessment->status === AssessmentStatus::Scheduled) {
                $this->ensureSlot($specialistId, $assessment->localStart(), $assessment->id, false);
            } else {
                $this->ensureSpecialist($specialistId);
            }
            $assessment->update(['specialist_id' => $specialistId, 'status_changed_by' => $actor->id, 'status_changed_at' => now()]);
        });

        return $this->show($assessment->refresh());
    }

    /**
     * A specialist's free start times on a day: on the half hour, within their working hours, the whole
     * assessment fitting before the range ends, and nothing else of theirs at that time.
     *
     * @return list<string>
     */
    public function freeTimes(int $specialistId, string $date, ?int $ignoreAssessmentId = null): array
    {
        $specialist = User::with(['workingHours', 'daysOff' => fn ($q) => $q->whereDate('date', $date)])->find($specialistId);
        if (! $specialist || $specialist->daysOff->isNotEmpty()) {
            return [];
        }
        $day = CarbonImmutable::parse($date, $this->slots->tz());
        $minutes = $this->minutes();
        $step = $this->slots->step();
        $times = [];
        foreach ($specialist->workingHours->where('weekday', $day->dayOfWeek) as $range) {
            $end = CarbonImmutable::parse("{$date} {$range->end_time}", $this->slots->tz());
            for ($t = CarbonImmutable::parse("{$date} {$range->start_time}", $this->slots->tz()); $t->addMinutes($minutes)->lte($end); $t = $t->addMinutes($step)) {
                if ($t->isFuture() && $this->slots->userIsFree($specialistId, $t->utc(), $t->utc()->addMinutes($minutes), null, $ignoreAssessmentId)) {
                    $times[] = $t->format('H:i');
                }
            }
        }
        sort($times);

        return array_values(array_unique($times));
    }

    // ---- Conducting (the specialist) ------------------------------------------------

    /** Opens the assessment (at any time): "new" asks everything; "continue" builds on the child's last assessment. */
    public function start(Assessment $assessment, string $mode, string $color, User $specialist): Assessment
    {
        DB::transaction(function () use ($assessment, $mode, $color, $specialist) {
            $assessment = $this->locked($assessment);
            $this->ensureConductor($assessment, $specialist);
            $this->ensureStatus($assessment, [AssessmentStatus::Scheduled]);

            $basedOn = null;
            if ($mode === 'continue') {
                $basedOn = $this->lastAssessed($assessment) ?? throw AssessmentException::nothingToContinue();
                if (strcasecmp((string) $basedOn->color, $color) === 0) {
                    throw AssessmentException::colorUsed();
                }
            }

            $assessment->update([
                'mode' => $mode,
                'color' => strtoupper($color),
                'based_on_id' => $basedOn?->id,
                'status' => AssessmentStatus::InProgress,
                'started_at' => now(),
                'status_changed_by' => $specialist->id,
                'status_changed_at' => now(),
            ]);

            // The 1s of the continued assessment come along as they are, in the colors they were scored in.
            if ($basedOn) {
                foreach ($basedOn->answers()->where('total', 1)->get() as $old) {
                    $assessment->answers()->create([
                        'item_id' => $old->item_id, 'score' => null, 'total' => 1, 'carried' => true,
                        'lower_color' => $old->lower_color, 'upper_color' => $old->upper_color,
                    ]);
                }
            }
        });

        return $this->show($assessment->refresh());
    }

    /** An incomplete assessment is continued with its remaining levels (same mode and color). */
    public function resume(Assessment $assessment, User $specialist): Assessment
    {
        DB::transaction(function () use ($assessment, $specialist) {
            $assessment = $this->locked($assessment);
            $this->ensureConductor($assessment, $specialist);
            $this->ensureStatus($assessment, [AssessmentStatus::Incomplete]);
            $assessment->update(['status' => AssessmentStatus::InProgress, 'status_changed_by' => $specialist->id, 'status_changed_at' => now()]);
        });

        return $this->show($assessment->refresh());
    }

    /**
     * The questions, level by level and domain by domain, with what the continued assessment gave each
     * and what was answered now. Items carried over or in a level already done are locked.
     */
    public function form(Assessment $assessment): array
    {
        $assessment->loadMissing(['child', 'levels']);
        $done = $assessment->levels->keyBy('level_id');
        $previous = $assessment->based_on_id ? AssessmentAnswer::where('assessment_id', $assessment->based_on_id)->get()->keyBy('item_id') : collect();
        $answers = $assessment->answers()->get()->keyBy('item_id');
        $domains = MilestoneDomain::orderBy('display_order')->orderBy('id')->get();
        $items = MilestoneItem::orderBy('display_order')->orderBy('id')->get()->groupBy(['level_id', 'domain_id']);

        return MilestoneLevel::orderBy('number')->get()->map(function (MilestoneLevel $level) use ($done, $previous, $answers, $domains, $items, $assessment) {
            $blocks = [];
            $counts = ['items' => 0, 'answered' => 0, 'carried' => 0];
            foreach ($domains as $domain) {
                $list = $items[$level->id][$domain->id] ?? collect();
                if ($list->isEmpty()) {
                    continue;
                }
                $blocks[] = [
                    'id' => $domain->id,
                    'name' => $domain->name,
                    'symbol' => $domain->symbol,
                    'items' => $list->values()->map(function (MilestoneItem $item, int $i) use ($level, $previous, $answers, $assessment, &$counts) {
                        $prev = $previous[$item->id] ?? null;
                        $answer = $answers[$item->id] ?? null;
                        $carried = (bool) $answer?->carried;
                        $counts['items']++;
                        if ($carried) {
                            $counts['carried']++;
                        } elseif ($answer) {
                            $counts['answered']++;
                        }

                        return [
                            'id' => $item->id,
                            'number' => ($level->number - 1) * 5 + $i + 1,
                            'title' => $this->text($item, 'title', $assessment->child),
                            'carried' => $carried,
                            'previous' => $prev ? ['total' => $prev->total, 'lower_color' => $prev->lower_color, 'upper_color' => $prev->upper_color] : null,
                            'options' => $prev && $prev->total == 0.5 ? [0, 0.5] : [0, 0.5, 1],
                            'score' => $carried ? null : $answer?->score,
                            'total' => $answer?->total,
                        ];
                    })->all(),
                ];
            }

            return [
                'id' => $level->id,
                'number' => $level->number,
                'name' => $level->name,
                'done' => $done->has($level->id),
                'done_at' => $done->get($level->id)?->done_at?->toIso8601String(),
                'items_count' => $counts['items'],
                'answered_count' => $counts['answered'],
                'carried_count' => $counts['carried'],
                'domains' => $blocks,
            ];
        })->all();
    }

    /** Saves answers as they are given (any number of times while in progress). @param list<array{item_id: int, score: float}> $answers */
    public function saveAnswers(Assessment $assessment, array $answers, User $specialist): Assessment
    {
        DB::transaction(function () use ($assessment, $answers, $specialist) {
            $assessment = $this->locked($assessment);
            $this->ensureConductor($assessment, $specialist);
            $this->ensureStatus($assessment, [AssessmentStatus::InProgress]);

            $doneLevels = $assessment->levels()->pluck('level_id')->all();
            $items = MilestoneItem::whereIn('id', array_column($answers, 'item_id'))->get(['id', 'level_id'])->keyBy('id');
            $current = $assessment->answers()->get()->keyBy('item_id');
            $previous = $assessment->based_on_id ? AssessmentAnswer::where('assessment_id', $assessment->based_on_id)->get()->keyBy('item_id') : collect();
            $color = $assessment->color;

            foreach ($answers as $row) {
                $itemId = (int) $row['item_id'];
                $score = (float) $row['score'];
                $item = $items[$itemId] ?? null;
                if (! $item || in_array($item->level_id, $doneLevels) || $current->get($itemId)?->carried) {
                    throw AssessmentException::itemLocked($itemId);
                }
                $prev = $previous[$itemId] ?? null;
                $halfBefore = $prev && $prev->total == 0.5;
                if (! in_array($score, $halfBefore ? [0.0, 0.5] : [0.0, 0.5, 1.0], true)) {
                    throw AssessmentException::badScore($itemId);
                }

                // After a ½: 0 keeps the lower half in the old color; 0.5 completes the box in this color.
                $values = $halfBefore
                    ? ['total' => 0.5 + $score, 'lower_color' => $prev->lower_color, 'upper_color' => $score == 0.5 ? $color : null]
                    : ['total' => $score, 'lower_color' => $score >= 0.5 ? $color : null, 'upper_color' => $score == 1.0 ? $color : null];
                $assessment->answers()->updateOrCreate(['item_id' => $itemId], ['score' => $score, 'carried' => false, ...$values]);
            }
        });

        return $assessment->refresh();
    }

    /**
     * Ends the sitting with the levels answered in it. All three done → completed. Levels left → the
     * specialist decides: close it (finished) or keep it incomplete to continue later.
     *
     * @param  list<int>  $levelIds
     */
    public function finish(Assessment $assessment, array $levelIds, ?bool $close, User $specialist): Assessment
    {
        DB::transaction(function () use ($assessment, $levelIds, $close, $specialist) {
            $assessment = $this->locked($assessment);
            $this->ensureConductor($assessment, $specialist);
            $this->ensureStatus($assessment, [AssessmentStatus::InProgress]);

            $done = $assessment->levels()->pluck('level_id')->all();
            $answered = $assessment->answers()->pluck('item_id')->flip();
            foreach (array_unique($levelIds) as $levelId) {
                if (in_array($levelId, $done)) {
                    throw AssessmentException::levelDone($levelId);
                }
                $missing = MilestoneItem::where('level_id', $levelId)->pluck('id')->reject(fn ($id) => isset($answered[$id]))->count();
                if ($missing) {
                    throw AssessmentException::unanswered($levelId, $missing);
                }
            }

            $remaining = MilestoneLevel::whereNotIn('id', [...$done, ...$levelIds])->orderBy('number')->pluck('id')->all();
            if ($remaining && $close === null) {
                throw AssessmentException::decisionRequired($remaining);
            }

            foreach (array_unique($levelIds) as $levelId) {
                AssessmentLevel::create(['assessment_id' => $assessment->id, 'level_id' => $levelId, 'done_at' => now(), 'done_by' => $specialist->id]);
            }
            $status = ! $remaining ? AssessmentStatus::Completed : ($close ? AssessmentStatus::Finished : AssessmentStatus::Incomplete);
            $assessment->update([
                'status' => $status,
                'closed_at' => $status === AssessmentStatus::Incomplete ? null : now(),
                'status_changed_by' => $specialist->id,
                'status_changed_at' => now(),
            ]);
        });

        return $this->notify($assessment->refresh(), 'result');
    }

    // ---- Result ------------------------------------------------------------------

    /**
     * The done levels: the chart (each item's box with its lower / upper colors) and, per domain, the
     * strengths, weaknesses and things to practise at home, in the child's own wording.
     */
    public function result(Assessment $assessment): array
    {
        $assessment->loadMissing(['child', 'levels']);
        $doneIds = $assessment->levels->pluck('level_id')->all();
        if (! $doneIds) {
            return ['levels' => []];
        }
        $answers = $assessment->answers()->get()->keyBy('item_id');
        $domains = MilestoneDomain::orderBy('display_order')->orderBy('id')->get();
        $items = MilestoneItem::whereIn('level_id', $doneIds)->orderBy('display_order')->orderBy('id')->get()->groupBy(['level_id', 'domain_id']);
        $child = $assessment->child;

        $levels = MilestoneLevel::whereIn('id', $doneIds)->orderBy('number')->get()->map(function (MilestoneLevel $level) use ($domains, $items, $answers, $child) {
            $columns = [];
            $summary = [];
            $score = 0.0;
            $max = 0;
            foreach ($domains as $domain) {
                $list = $items[$level->id][$domain->id] ?? collect();
                if ($list->isEmpty()) {
                    continue;
                }
                $row = ['symbol' => $domain->symbol, 'name' => $domain->name, 'strengths' => [], 'weaknesses' => [], 'practice' => []];
                $domainScore = 0.0;
                $boxes = $list->values()->map(function (MilestoneItem $item, int $i) use ($level, $answers, $child, &$row, &$domainScore) {
                    $answer = $answers[$item->id] ?? null;
                    $total = (float) ($answer?->total ?? 0);
                    $domainScore += $total;
                    foreach ($this->summaryFields($total) as $kind => $fields) {
                        foreach ($fields as $field) {
                            if (filled($text = $this->text($item, $field, $child))) {
                                $row[$kind][] = $text;
                            }
                        }
                    }

                    return [
                        'id' => $item->id,
                        'number' => ($level->number - 1) * 5 + $i + 1,
                        'title' => $this->text($item, 'title', $child),
                        'total' => $total,
                        'lower_color' => $answer?->lower_color,
                        'upper_color' => $answer?->upper_color,
                    ];
                })->all();
                $columns[] = ['id' => $domain->id, 'name' => $domain->name, 'symbol' => $domain->symbol, 'chart_title' => $domain->chart_title, 'score' => $domainScore, 'max' => count($boxes), 'items' => $boxes];
                $summary[] = $row;
                $score += $domainScore;
                $max += count($boxes);
            }

            return ['id' => $level->id, 'number' => $level->number, 'name' => $level->name, 'score' => $score, 'max' => $max, 'domains' => $columns, 'summary' => $summary];
        })->all();

        return ['levels' => $levels];
    }

    /** Records or undoes the payment at the centre; $feeGiven sets the amount too (null = no fee). */
    public function setPayment(Assessment $assessment, ?string $method, User $actor, mixed $fee = null, bool $feeGiven = false): Assessment
    {
        if ($assessment->status === AssessmentStatus::Cancelled) {
            throw AssessmentException::wrongStatus($assessment->status->value);
        }
        $changes = $method
            ? ['payment_method' => $method, 'paid_at' => now(), 'paid_by' => $actor->id]
            : ['payment_method' => null, 'paid_at' => null, 'paid_by' => null];
        if ($feeGiven) {
            $changes['fee'] = $fee === null ? null : round((float) $fee, 2);
            $changes['currency'] = $assessment->currency ?: Setting::get('booking.currency', 'JOD');
        }
        $assessment->update($changes);

        return $this->show($assessment->refresh());
    }

    /** Changes what the parent has to pay (null = no fee). Once paid, the payment is undone first. */
    public function setFee(Assessment $assessment, mixed $fee): Assessment
    {
        if ($assessment->status === AssessmentStatus::Cancelled) {
            throw AssessmentException::wrongStatus($assessment->status->value);
        }
        if ($assessment->paid_at !== null) {
            throw AssessmentException::alreadyPaid();
        }
        $assessment->update([
            'fee' => $fee === null ? null : round((float) $fee, 2),
            'currency' => $assessment->currency ?: Setting::get('booking.currency', 'JOD'),
        ]);

        return $this->show($assessment->refresh());
    }

    // ---- Parent ---------------------------------------------------------------------

    public function forGuardian(User $parent): Collection
    {
        return Assessment::query()->with($this->with)->where('guardian_id', $parent->id)->latest('starts_at')->get();
    }

    public function ensureOwnedBy(Assessment $assessment, User $parent): void
    {
        if ($assessment->guardian_id !== $parent->id) {
            throw (new ModelNotFoundException)->setModel(Assessment::class, [$assessment->id]);
        }
    }

    // ---- Reminders --------------------------------------------------------------------

    public function sendReminders(): int
    {
        $due = Assessment::query()
            ->where('status', AssessmentStatus::Scheduled)
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours((int) config('booking.reminder_hours'))])
            ->get();
        foreach ($due as $assessment) {
            $assessment->update(['reminder_sent_at' => now()]);
            $this->notify($assessment, 'reminder');
        }

        return $due->count();
    }

    // ---- Internals ----------------------------------------------------------------------

    private function minutes(): int
    {
        return (int) config('booking.assessment_minutes');
    }

    /** early: before the start window opens; late: after the assessment's end; otherwise on_time. */
    private function timing(Assessment $assessment): string
    {
        return match (true) {
            now()->lt($assessment->starts_at->subMinutes((int) config('booking.start_early_minutes'))) => 'early',
            now()->gt($assessment->ends_at) => 'late',
            default => 'on_time',
        };
    }

    private function locked(Assessment $assessment): Assessment
    {
        return Assessment::whereKey($assessment->id)->lockForUpdate()->firstOrFail();
    }

    /** The child's latest other assessment with at least one level done. */
    private function lastAssessed(Assessment $assessment): ?Assessment
    {
        return Assessment::where('child_id', $assessment->child_id)->whereKeyNot($assessment->id)
            ->whereHas('levels')->latest('starts_at')->latest('id')->first();
    }

    private function ensureConductor(Assessment $assessment, User $user): void
    {
        if (! $user->is_specialist || $assessment->specialist_id !== $user->id) {
            throw AssessmentException::notYours();
        }
    }

    /** @param list<AssessmentStatus> $allowed */
    private function ensureStatus(Assessment $assessment, array $allowed): void
    {
        if (! in_array($assessment->status, $allowed, true)) {
            throw AssessmentException::wrongStatus($assessment->status->value);
        }
    }

    private function ensureSpecialist(int $specialistId): User
    {
        $user = User::whereKey($specialistId)->lockForUpdate()->first();
        if (! $user || ! $user->is_specialist || ! $user->isActive()) {
            throw AssessmentException::notSpecialist();
        }

        return $user;
    }

    /** Staff may book any half hour (hours not enforced) when the specialist has nothing else then. */
    private function ensureSlot(int $specialistId, CarbonImmutable $startLocal, ?int $ignore, bool $mustBeFuture = true): void
    {
        $this->ensureSpecialist($specialistId);
        if ($mustBeFuture && $startLocal->isPast()) {
            throw AssessmentException::pastTime();
        }
        $start = $startLocal->utc();
        if (! $this->slots->userIsFree($specialistId, $start, $start->addMinutes($this->minutes()), null, $ignore)) {
            throw AssessmentException::slotUnavailable();
        }
    }

    /** @param list<AssessmentStatus> $from */
    private function setStatus(Assessment $assessment, array $from, AssessmentStatus $to, ?string $reason, User $actor): Assessment
    {
        return DB::transaction(function () use ($assessment, $from, $to, $reason, $actor) {
            $assessment = $this->locked($assessment);
            $this->ensureStatus($assessment, $from);
            $assessment->update(['status' => $to, 'status_reason' => $reason, 'status_changed_by' => $actor->id, 'status_changed_at' => now()]);

            return $assessment;
        });
    }

    /** Which wording fields a mark adds to the strengths, the weaknesses and the home practice. */
    private function summaryFields(float $total): array
    {
        return match (true) {
            $total >= 1 => ['strengths' => ['strength']],
            $total >= 0.5 => ['strengths' => ['half_strength'], 'weaknesses' => ['half_weakness'], 'practice' => ['practice']],
            default => ['weaknesses' => ['zero_weakness'], 'practice' => ['practice']],
        };
    }

    /** An item's text for the child's gender, {{name}} replaced by the child's first name. */
    private function text(MilestoneItem $item, string $field, ?Child $child): string
    {
        $wording = MilestoneItem::normalizeWording($item->wording);
        $gender = $child?->gender?->value === 'female' ? 'female' : 'male';
        $text = $wording[$gender][$field] ?: $wording[$gender === 'male' ? 'female' : 'male'][$field];

        return trim(preg_replace('/\{\{\s*name\s*\}\}/u', (string) $child?->first_name, $text));
    }

    /** The change stands even if the email cannot be sent; the failure goes to the log. */
    private function notify(Assessment $assessment, string $kind): Assessment
    {
        $assessment = $this->show($assessment->refresh());
        try {
            $assessment->guardian?->notify(new AssessmentNotification($assessment, $kind));
        } catch (Throwable $e) {
            report($e);
        }

        return $assessment;
    }
}

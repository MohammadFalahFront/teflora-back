<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAgeGroup;
use App\Models\AssessmentDomain;
use App\Models\AssessmentDomainScore;
use App\Models\AssessmentGoal;
use App\Models\AssessmentItem;
use App\Models\AssessmentResult;
use App\Models\AssessmentScoreOption;
use App\Models\AssessmentTool;
use App\Models\Booking;
use App\Models\Consultation;
use App\Models\IepGoal;
use App\Models\IepPlan;
use App\Models\Recommendation;
use App\Models\Report;
use App\Models\RequiredAssessment;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClinicalController extends Controller
{
    private const MODELS = [
        'assessment_tools' => AssessmentTool::class,
        'assessment_age_groups' => AssessmentAgeGroup::class,
        'assessment_domains' => AssessmentDomain::class,
        'assessment_goals' => AssessmentGoal::class,
        'assessment_items' => AssessmentItem::class,
        'assessment_score_options' => AssessmentScoreOption::class,
        'consultations' => Consultation::class,
        'required_assessments' => RequiredAssessment::class,
        'assessments' => Assessment::class,
        'assessment_results' => AssessmentResult::class,
        'recommendations' => Recommendation::class,
        'reports' => Report::class,
        'iep_plans' => IepPlan::class,
        'iep_goals' => IepGoal::class,
    ];

    private const TRANSLATABLE = [
        AssessmentTool::class => ['name', 'description'],
        AssessmentAgeGroup::class => ['name'],
        AssessmentDomain::class => ['name', 'description'],
        AssessmentGoal::class => ['title', 'question'],
        AssessmentItem::class => ['title', 'criteria', 'materials'],
        AssessmentScoreOption::class => ['label'],
    ];

    private const RULES = [
        'assessment_tools' => [
            'code' => 'required|string|max:30',
            'name' => 'required|array',
            'name.ar' => 'required|string|max:255',
            'name.en' => 'nullable|string|max:255',
            'description' => 'nullable|array',
            'version' => 'nullable|string|max:20',
            'min_age_months' => 'nullable|integer|min:0|max:240',
            'max_age_months' => 'nullable|integer|min:0|max:240',
            'default_duration_minutes' => 'required|integer|min:1|max:1440',
            'price' => 'nullable|numeric|min:0',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/'],
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0|max:65535',
            'employee_ids' => 'sometimes|array',
            'employee_ids.*' => 'integer|exists:employees,id',
        ],
        'assessment_age_groups' => [
            'assessment_tool_id' => 'required|integer|exists:assessment_tools,id',
            'code' => 'required|string|max:30',
            'name' => 'required|array',
            'name.ar' => 'required|string|max:255',
            'name.en' => 'nullable|string|max:255',
            'from_months' => 'required|integer|min:0|max:240',
            'to_months' => 'required|integer|min:0|max:240',
            'sort_order' => 'sometimes|integer|min:0|max:65535',
            'is_active' => 'sometimes|boolean',
        ],
        'assessment_domains' => [
            'assessment_tool_id' => 'required|integer|exists:assessment_tools,id',
            'parent_id' => 'nullable|integer|exists:assessment_domains,id',
            'code' => 'required|string|max:30',
            'symbol' => 'nullable|string|max:10',
            'name' => 'required|array',
            'name.ar' => 'required|string|max:255',
            'name.en' => 'nullable|string|max:255',
            'description' => 'nullable|array',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/'],
            'sort_order' => 'sometimes|integer|min:0|max:65535',
            'is_active' => 'sometimes|boolean',
        ],
        'assessment_goals' => [
            'assessment_tool_id' => 'required|integer|exists:assessment_tools,id',
            'assessment_domain_id' => 'required|integer|exists:assessment_domains,id',
            'assessment_age_group_id' => 'nullable|integer|exists:assessment_age_groups,id',
            'code' => 'nullable|string|max:30',
            'title' => 'required|array',
            'title.ar' => 'required|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'question' => 'nullable|array',
            'sort_order' => 'sometimes|integer|min:0|max:65535',
            'is_active' => 'sometimes|boolean',
        ],
        'assessment_items' => [
            'assessment_tool_id' => 'required|integer|exists:assessment_tools,id',
            'assessment_domain_id' => 'required|integer|exists:assessment_domains,id',
            'assessment_goal_id' => 'nullable|integer|exists:assessment_goals,id',
            'assessment_age_group_id' => 'nullable|integer|exists:assessment_age_groups,id',
            'code' => 'required|string|max:30',
            'title' => 'required|array',
            'title.ar' => 'required|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'criteria' => 'nullable|array',
            'materials' => 'nullable|array',
            'test_method' => 'nullable|string|max:20',
            'age_from_months' => 'nullable|integer|min:0|max:240',
            'age_to_months' => 'nullable|integer|min:0|max:240',
            'max_score' => 'required|numeric|min:0.01|max:999.99',
            'wording' => 'nullable|array',
            'sort_order' => 'sometimes|integer|min:0|max:65535',
            'is_active' => 'sometimes|boolean',
        ],
        'assessment_score_options' => [
            'assessment_tool_id' => 'required|integer|exists:assessment_tools,id',
            'symbol' => 'required|string|max:10',
            'label' => 'required|array',
            'label.ar' => 'required|string|max:255',
            'label.en' => 'nullable|string|max:255',
            'value' => 'nullable|numeric|min:0|max:999.99',
            'outcome' => 'required|in:mastered,emerging,not_mastered,not_applicable',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/'],
            'sort_order' => 'sometimes|integer|min:0|max:65535',
        ],
        'consultations' => [
            'booking_id' => 'nullable|integer|exists:bookings,id',
            'child_id' => 'required|integer|exists:children,id',
            'consultant_id' => 'required|integer|exists:employees,id',
            'consultation_date' => 'required|date',
            'health_notes' => 'nullable|string',
            'findings' => 'nullable|array',
            'summary' => 'nullable|string',
            'consultant_recommendations' => 'nullable|string',
            'status' => 'sometimes|in:draft,completed,cancelled',
        ],
        'required_assessments' => [
            'consultation_id' => 'nullable|integer|exists:consultations,id',
            'child_id' => 'required|integer|exists:children,id',
            'assessment_tool_id' => 'required|integer|exists:assessment_tools,id',
            'assessment_age_group_id' => 'nullable|integer|exists:assessment_age_groups,id',
            'assigned_to' => 'nullable|integer|exists:employees,id',
            'due_date' => 'nullable|date',
            'reason' => 'sometimes|in:consultation,parent_request,admin_request',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'status' => 'sometimes|in:pending,assigned,booked,awaiting_payment,completed,cancelled',
            'booking_id' => 'nullable|integer|exists:bookings,id',
            'notes' => 'nullable|string',
        ],
        'assessments' => [
            'child_id' => 'required|integer|exists:children,id',
            'assessment_tool_id' => 'required|integer|exists:assessment_tools,id',
            'assessment_age_group_id' => 'nullable|integer|exists:assessment_age_groups,id',
            'assessor_id' => 'required|integer|exists:employees,id',
            'booking_id' => 'nullable|integer|exists:bookings,id',
            'required_assessment_id' => 'nullable|integer|exists:required_assessments,id',
            'assessment_date' => 'required|date',
            'chronological_age_months' => 'required|integer|min:0|max:240',
            'developmental_age_months' => 'nullable|integer|min:0|max:240',
            'summary' => 'nullable|array',
            'behavior_during_assessment' => 'nullable|string',
            'notes' => 'nullable|string',
        ],
        'assessment_results' => [
            'assessment_id' => 'required|integer|exists:assessments,id',
            'assessment_item_id' => 'required|integer|exists:assessment_items,id',
            'assessment_score_option_id' => 'nullable|integer|exists:assessment_score_options,id',
            'score' => 'nullable|numeric|min:0|max:999.99',
            'include_in_plan' => 'sometimes|boolean',
            'method' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
        ],
        'recommendations' => [
            'child_id' => 'required|integer|exists:children,id',
            'consultation_id' => 'nullable|integer|exists:consultations,id',
            'assessment_id' => 'nullable|integer|exists:assessments,id',
            'author_id' => 'required|integer|exists:employees,id',
            'service_id' => 'nullable|integer|exists:services,id',
            'program_id' => 'nullable|integer|exists:programs,id',
            'category' => 'required|string|max:30',
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'sessions_per_week' => 'nullable|integer|min:1|max:50',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'status' => 'sometimes|in:draft,approved,published',
            'visible_to_parent' => 'sometimes|boolean',
        ],
        'reports' => [
            'child_id' => 'required|integer|exists:children,id',
            'author_id' => 'required|integer|exists:employees,id',
            'assessment_id' => 'nullable|integer|exists:assessments,id',
            'type' => 'required|in:assessment,consultation,summary',
            'title' => 'required|string|max:255',
            'content' => 'nullable|array',
            'summary' => 'nullable|string',
        ],
        'iep_plans' => [
            'child_id' => 'required|integer|exists:children,id',
            'assessment_id' => 'nullable|integer|exists:assessments,id',
            'created_by' => 'required|integer|exists:employees,id',
            'title' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'summary' => 'nullable|string',
        ],
        'iep_goals' => [
            'iep_plan_id' => 'required|integer|exists:iep_plans,id',
            'assessment_domain_id' => 'nullable|integer|exists:assessment_domains,id',
            'assessment_item_id' => 'nullable|integer|exists:assessment_items,id',
            'specialization_id' => 'nullable|integer|exists:specializations,id',
            'responsible_employee_id' => 'nullable|integer|exists:employees,id',
            'type' => 'sometimes|in:long,short',
            'parent_goal_id' => 'nullable|integer|exists:iep_goals,id',
            'goal' => 'required|string',
            'baseline' => 'nullable|string',
            'mastery_criteria' => 'nullable|string|max:255',
            'target_percentage' => 'required|integer|between:1,100',
            'target_date' => 'nullable|date',
            'sort_order' => 'sometimes|integer|min:0|max:65535',
        ],
    ];

    private const RELATIONS = [
        'assessment_tools' => ['employees.user'],
        'assessment_age_groups' => ['tool'],
        'assessment_domains' => ['tool', 'parent'],
        'assessment_goals' => ['tool', 'domain', 'ageGroup'],
        'assessment_items' => ['tool', 'domain', 'goal', 'ageGroup'],
        'assessment_score_options' => ['tool'],
        'consultations' => ['child', 'consultant.user', 'booking'],
        'required_assessments' => ['child', 'tool', 'ageGroup', 'assignee.user', 'consultation'],
        'assessments' => ['child', 'tool', 'ageGroup', 'assessor.user', 'requiredAssessment', 'results.item.domain', 'results.scoreOption', 'domainScores.domain'],
        'assessment_results' => ['assessment', 'item', 'scoreOption'],
        'recommendations' => ['child', 'consultation', 'assessment', 'author.user', 'service', 'program'],
        'reports' => ['child', 'author.user', 'assessment', 'approver'],
        'iep_plans' => ['child', 'assessment', 'creator.user', 'approver', 'goals.domain', 'goals.item', 'goals.specialization', 'goals.responsibleEmployee.user'],
        'iep_goals' => ['plan', 'domain', 'item', 'specialization', 'responsibleEmployee.user'],
    ];

    public function index(Request $request, string $resource): JsonResponse
    {
        $this->authorize($request, $resource, 'index');
        $class = $this->model($resource);
        $query = $class::query()->with(self::RELATIONS[$resource] ?? []);
        $this->applyFilters($query, $request, $resource);
        $perPage = min(100, max(1, (int) $request->query('per_page', 10)));
        $paginator = $query->orderByDesc('id')->paginate($perPage);

        return ApiResponse::paginated($paginator->through(fn (Model $record) => $this->present($record)), null);
    }

    public function show(Request $request, string $resource, int $record): JsonResponse
    {
        $this->authorize($request, $resource, 'show');
        $class = $this->model($resource);

        return ApiResponse::success($this->present($class::with(self::RELATIONS[$resource] ?? [])->findOrFail($record)));
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $this->authorize($request, $resource, 'create');
        $data = $this->validateData($request, $resource, false);
        $this->assertRelationsMatch($resource, $data);
        $class = $this->model($resource);

        $record = DB::transaction(function () use ($class, $resource, $data, $request): Model {
            $record = $class::create($this->normalizeForCreate($resource, $data, $request->user()));
            $this->syncEmployees($resource, $record, $data);

            return $record->load(self::RELATIONS[$resource] ?? []);
        });

        return ApiResponse::created($this->present($record));
    }

    public function update(Request $request, string $resource, int $record): JsonResponse
    {
        $this->authorize($request, $resource, 'update');
        $model = $this->model($resource);
        $item = $model::query()->findOrFail($record);
        $data = $this->validateData($request, $resource, true);
        $this->assertRelationsMatch($resource, [...$item->getAttributes(), ...$data]);

        if ($resource === 'assessments' && ! in_array($item->status, ['draft', 'rejected'], true)) {
            abort(409, 'Only draft or rejected assessments can be edited.');
        }
        if (in_array($resource, ['reports', 'iep_plans'], true) && ! in_array($item->status, ['draft', 'rejected'], true)) {
            abort(409, 'Only draft or rejected records can be edited.');
        }

        if ($resource === 'required_assessments' && array_key_exists('assigned_to', $data)) {
            $data['assigned_at'] = $data['assigned_to'] ? now() : null;
            if (isset($data['assigned_to'])) {
                $data['status'] = 'assigned';
            } elseif ($data['assigned_to'] === null) {
                $data['status'] = 'pending';
            }
        }
        if ($resource === 'consultations' && ($data['status'] ?? null) === 'completed') {
            $data['completed_at'] = now();
        }

        DB::transaction(function () use ($item, $resource, $data): void {
            $item->update(Arr::except($data, ['employee_ids']));
            $this->syncEmployees($resource, $item, $data);
        });

        return ApiResponse::updated($this->present($item->fresh()->load(self::RELATIONS[$resource] ?? [])));
    }

    public function destroy(Request $request, string $resource, int $record): JsonResponse
    {
        $this->authorize($request, $resource, 'delete');
        $class = $this->model($resource);
        $item = $class::query()->findOrFail($record);
        abort_if($this->isInUse($resource, $item->id), 409, 'This record is linked to clinical data and cannot be deleted.');
        if ($resource === 'assessments' && ! in_array($item->status, ['draft', 'rejected'], true)) {
            abort(409, 'Only draft or rejected assessments can be deleted.');
        }
        if (in_array($resource, ['reports', 'iep_plans'], true) && ! in_array($item->status, ['draft', 'rejected'], true)) {
            abort(409, 'Only draft or rejected records can be deleted.');
        }
        $item->delete();

        return ApiResponse::deleted();
    }

    public function options(Request $request, string $resource): JsonResponse
    {
        $this->authorize($request, $resource, 'index');
        $class = $this->model($resource);
        $query = $class::query()->orderBy('id');
        if ($query->getModel()->isFillable('is_active')) {
            $query->where('is_active', true);
        }
        if ($request->filled('assessment_tool_id') && $query->getModel()->isFillable('assessment_tool_id')) {
            $query->where('assessment_tool_id', $request->integer('assessment_tool_id'));
        }
        $records = $query->limit(500)->get();

        return ApiResponse::success($records->map(fn (Model $record) => [
            'id' => $record->id,
            'name' => $this->optionLabel($record),
            'label' => $this->optionLabel($record),
            'code' => $record->getAttribute('code'),
            'symbol' => $record->getAttribute('symbol'),
            'value' => $record->getAttribute('value'),
            'outcome' => $record->getAttribute('outcome'),
            'assessment_tool_id' => $record->getAttribute('assessment_tool_id'),
        ]));
    }

    public function saveResults(Request $request, int $record): JsonResponse
    {
        $this->authorize($request, 'assessments', 'update');
        $assessment = Assessment::query()->findOrFail($record);
        abort_unless(in_array($assessment->status, ['draft', 'in_progress'], true), 409, 'Results can only be changed before submission.');

        $data = $request->validate([
            'results' => ['required', 'array', 'min:1'],
            'results.*.assessment_item_id' => ['required', 'integer', 'distinct', 'exists:assessment_items,id'],
            'results.*.assessment_score_option_id' => ['nullable', 'integer', 'exists:assessment_score_options,id'],
            'results.*.score' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'results.*.include_in_plan' => ['sometimes', 'boolean'],
            'results.*.method' => ['nullable', 'string', 'max:20'],
            'results.*.notes' => ['nullable', 'string'],
        ]);

        foreach ($data['results'] as $result) {
            $item = AssessmentItem::query()->findOrFail($result['assessment_item_id']);
            if ((int) $item->assessment_tool_id !== (int) $assessment->assessment_tool_id) {
                throw ValidationException::withMessages(['results' => 'Every item must belong to the selected assessment tool.']);
            }
            $eligible = AssessmentItem::query()
                ->whereKey($item->id)
                ->where('is_active', true)
                ->where(fn (Builder $query) => $query->whereNull('assessment_age_group_id')->orWhere('assessment_age_group_id', $assessment->assessment_age_group_id))
                ->where(fn (Builder $query) => $query->whereNull('age_from_months')->orWhere('age_from_months', '<=', $assessment->chronological_age_months))
                ->where(fn (Builder $query) => $query->whereNull('age_to_months')->orWhere('age_to_months', '>=', $assessment->chronological_age_months))
                ->exists();
            if (! $eligible) {
                throw ValidationException::withMessages(['results' => "Item {$item->code} is not applicable to this assessment."]);
            }
            if (isset($result['score']) && (float) $result['score'] > (float) $item->max_score) {
                throw ValidationException::withMessages(['results' => "Score exceeds the maximum for item {$item->code}."]);
            }
            if (! empty($result['assessment_score_option_id'])) {
                $option = AssessmentScoreOption::query()->findOrFail($result['assessment_score_option_id']);
                if ((int) $option->assessment_tool_id !== (int) $assessment->assessment_tool_id) {
                    throw ValidationException::withMessages(['results' => 'Every score option must belong to the selected assessment tool.']);
                }
                if ($option->value !== null && (float) $option->value > (float) $item->max_score) {
                    throw ValidationException::withMessages(['results' => "Score option exceeds the maximum for item {$item->code}."]);
                }
            }
        }

        DB::transaction(function () use ($assessment, $data): void {
            foreach ($data['results'] as $result) {
                $assessment->results()->updateOrCreate(
                    ['assessment_item_id' => $result['assessment_item_id']],
                    Arr::except($result, ['assessment_item_id']),
                );
            }
            if ($assessment->status === 'draft') {
                $assessment->update(['status' => 'in_progress', 'started_at' => now()]);
            }
        });

        return ApiResponse::updated($this->present($assessment->fresh()->load(self::RELATIONS['assessments'])));
    }

    public function assessmentWorkspace(Request $request, int $record): JsonResponse
    {
        $this->authorize($request, 'assessments', 'show');
        $assessment = Assessment::query()->with(self::RELATIONS['assessments'])->findOrFail($record);
        $items = AssessmentItem::query()
            ->with(['domain', 'results' => fn ($query) => $query->where('assessment_id', $assessment->id)])
            ->where('assessment_tool_id', $assessment->assessment_tool_id)
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('assessment_age_group_id')->orWhere('assessment_age_group_id', $assessment->assessment_age_group_id))
            ->where(fn (Builder $query) => $query->whereNull('age_from_months')->orWhere('age_from_months', '<=', $assessment->chronological_age_months))
            ->where(fn (Builder $query) => $query->whereNull('age_to_months')->orWhere('age_to_months', '>=', $assessment->chronological_age_months))
            ->orderBy('assessment_domain_id')
            ->orderBy('sort_order')
            ->get()
            ->map(function (AssessmentItem $item) {
                $result = $item->results->first();

                return [
                    'id' => $item->id,
                    'code' => $item->code,
                    'title' => $item->getTranslation('title', app()->getLocale()),
                    'domain_name' => $item->domain?->getTranslation('name', app()->getLocale()),
                    'max_score' => $item->max_score,
                    'score' => $result?->score,
                    'assessment_score_option_id' => $result?->assessment_score_option_id,
                    'include_in_plan' => $result?->include_in_plan ?? false,
                    'method' => $result?->method,
                    'notes' => $result?->notes,
                ];
            });
        $scoreOptions = AssessmentScoreOption::query()
            ->where('assessment_tool_id', $assessment->assessment_tool_id)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (AssessmentScoreOption $option) => [
                'id' => $option->id,
                'symbol' => $option->symbol,
                'label' => $option->getTranslation('label', app()->getLocale()),
                'value' => $option->value,
                'outcome' => $option->outcome,
                'color' => $option->color,
            ]);

        return ApiResponse::success([
            'assessment' => $this->present($assessment),
            'items' => $items,
            'score_options' => $scoreOptions,
        ]);
    }

    public function generatePlanGoals(Request $request, int $record): JsonResponse
    {
        $this->authorize($request, 'iep_plans', 'update');
        $plan = IepPlan::query()->with('child')->findOrFail($record);
        abort_unless(in_array($plan->status, ['draft', 'rejected'], true), 409, 'Goals can only be generated for a draft plan.');
        abort_if($plan->goals()->exists(), 409, 'This plan already contains goals.');
        abort_if(! $plan->assessment_id, 422, 'Select an assessment before generating goals.');

        $assessment = Assessment::query()->with(['results.item', 'results.scoreOption'])->findOrFail($plan->assessment_id);
        abort_unless($assessment->child_id === $plan->child_id, 422, 'The assessment must belong to the same child as the plan.');
        abort_unless(in_array($assessment->status, ['approved', 'sent_to_parent'], true), 409, 'Only approved assessments can be used to generate a plan.');
        $gender = $plan->child->gender === 'female' ? 'female' : 'male';

        $goals = DB::transaction(function () use ($assessment, $gender, $plan): array {
            $generated = [];
            foreach ($assessment->results->where('include_in_plan', true) as $result) {
                $item = $result->item;
                $symbol = $result->scoreOption?->symbol;
                $wording = $item->wording ?? [];
                $candidate = $wording[$gender]['scores'][$symbol]['plan_goal'] ?? $wording[$gender]['title'] ?? null;
                $goalText = is_string($candidate) && trim($candidate) !== ''
                    ? str_replace('{{name}}', $plan->child->getTranslation('first_name', app()->getLocale()), $candidate)
                    : $item->getTranslation('title', app()->getLocale());
                $baseline = $result->score ?? $result->scoreOption?->value;

                $generated[] = $plan->goals()->create([
                    'assessment_domain_id' => $item->assessment_domain_id,
                    'assessment_item_id' => $item->id,
                    'type' => 'long',
                    'goal' => $goalText,
                    'baseline' => $baseline === null ? null : (string) $baseline,
                    'sort_order' => count($generated),
                ]);
            }

            return $generated;
        });

        return ApiResponse::created($this->present($plan->fresh()->load(self::RELATIONS['iep_plans'])));
    }

    public function transition(Request $request, string $resource, int $record, string $action): JsonResponse
    {
        $this->authorize($request, $resource, $action);
        $class = $this->model($resource);
        $item = $class::query()->findOrFail($record);

        if ($action === 'submit') {
            abort_unless(in_array($item->status, ['draft', 'rejected', 'in_progress'], true), 409, 'This record cannot be submitted from its current status.');
            if ($resource === 'assessments') {
                $this->calculateAssessmentScores($item);
            } elseif ($resource === 'reports') {
                abort_if(blank($item->title), 422, 'A report title is required before submission.');
            } elseif ($resource === 'iep_plans') {
                abort_if($item->goals()->doesntExist(), 422, 'Add at least one goal before submitting the plan.');
            }
            $item->update(['status' => 'pending_approval', 'submitted_at' => now()]);
        } elseif ($action === 'approve') {
            abort_unless($item->status === 'pending_approval', 409, 'Only records awaiting approval can be approved.');
            $item->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        } elseif ($action === 'publish') {
            abort_unless($item->status === 'approved', 409, 'Only approved records can be shared with the family.');
            if ($resource === 'assessments') {
                $item->update(['status' => 'sent_to_parent', 'sent_to_parent_at' => now(), 'sent_to_parent_by' => $request->user()->id]);
                $item->requiredAssessment?->update(['status' => 'completed']);
            } elseif ($resource === 'reports') {
                $item->update(['status' => 'published', 'published_at' => now()]);
            } elseif ($resource === 'iep_plans') {
                $item->update(['status' => 'sent_to_parent']);
            } elseif ($resource === 'recommendations') {
                $item->update(['status' => 'published', 'visible_to_parent' => true]);
            }
        } else {
            abort(404);
        }

        return ApiResponse::updated($this->present($item->fresh()->load(self::RELATIONS[$resource] ?? [])));
    }

    private function validateData(Request $request, string $resource, bool $updating): array
    {
        abort_unless(isset(self::RULES[$resource]), 404);
        $rules = self::RULES[$resource];
        if ($updating) {
            foreach ($rules as $field => $rule) {
                $parts = is_array($rule) ? $rule : explode('|', $rule);
                $rules[$field] = array_values(array_merge(['sometimes'], array_filter($parts, fn ($part) => $part !== 'sometimes')));
            }
        }
        $uniqueCodeTables = [
            'assessment_tools' => 'assessment_tools',
            'assessment_age_groups' => 'assessment_age_groups',
            'assessment_domains' => 'assessment_domains',
            'assessment_items' => 'assessment_items',
        ];
        if (isset($uniqueCodeTables[$resource])) {
            $toolId = $request->input('assessment_tool_id');
            if ($toolId === null && $updating) {
                $class = $this->model($resource);
                $toolId = $class::query()->findOrFail($request->route('record'))->getAttribute('assessment_tool_id');
            }
            $unique = Rule::unique($uniqueCodeTables[$resource], 'code');
            if ($request->route('record')) {
                $unique->ignore($request->route('record'));
            }
            if ($resource !== 'assessment_tools' && $toolId !== null) {
                $unique->where('assessment_tool_id', $toolId);
            }
            $codeRules = $rules['code'] ?? [];
            $codeRules = is_array($codeRules) ? $codeRules : explode('|', $codeRules);
            $rules['code'] = array_merge($codeRules, [$unique]);
        }

        return $request->validate($rules);
    }

    private function normalizeForCreate(string $resource, array $data, User $user): array
    {
        unset($data['employee_ids']);
        if ($resource === 'assessments') {
            $data['reference'] = $this->reference('ASM');
            $data['status'] = 'draft';
        } elseif ($resource === 'reports') {
            $data['reference'] = $this->reference('RPT');
            $data['status'] = 'draft';
        } elseif ($resource === 'iep_plans') {
            $data['status'] = 'draft';
        } elseif ($resource === 'consultations') {
            $data['status'] = 'draft';
        } elseif ($resource === 'recommendations') {
            $data['status'] = 'draft';
        }
        if ($resource === 'required_assessments') {
            $data['requested_by'] = $user->id;
            if (! empty($data['assigned_to'])) {
                $data['assigned_at'] = now();
                $data['status'] = 'assigned';
            }
        }

        return $data;
    }

    private function assertRelationsMatch(string $resource, array $data): void
    {
        $pairs = match ($resource) {
            'assessment_goals' => [['assessment_domain_id', 'assessment_tool_id', AssessmentDomain::class], ['assessment_age_group_id', 'assessment_tool_id', AssessmentAgeGroup::class]],
            'assessment_items' => [['assessment_domain_id', 'assessment_tool_id', AssessmentDomain::class], ['assessment_goal_id', 'assessment_tool_id', AssessmentGoal::class], ['assessment_age_group_id', 'assessment_tool_id', AssessmentAgeGroup::class]],
            'assessment_score_options' => [],
            default => [],
        };
        foreach ($pairs as [$foreignKey, $toolKey, $class]) {
            if (! empty($data[$foreignKey]) && isset($data[$toolKey]) && ! $class::query()->whereKey($data[$foreignKey])->where('assessment_tool_id', $data[$toolKey])->exists()) {
                throw ValidationException::withMessages([$foreignKey => 'The selected record must belong to the selected assessment tool.']);
            }
        }
        if ($resource === 'assessment_domains' && ! empty($data['parent_id'])) {
            $parent = AssessmentDomain::query()->findOrFail($data['parent_id']);
            if (isset($data['assessment_tool_id']) && (int) $parent->assessment_tool_id !== (int) $data['assessment_tool_id']) {
                throw ValidationException::withMessages(['parent_id' => 'The parent domain must belong to the selected assessment tool.']);
            }
        }
        if ($resource === 'consultations' && ! empty($data['booking_id'])) {
            $booking = Booking::query()->findOrFail($data['booking_id']);
            if ($booking->type !== 'consultation' || (int) $booking->child_id !== (int) $data['child_id']) {
                throw ValidationException::withMessages(['booking_id' => 'The booking must be a consultation for the selected child.']);
            }
        }
        if ($resource === 'required_assessments') {
            if (! empty($data['consultation_id'])) {
                $consultation = Consultation::query()->findOrFail($data['consultation_id']);
                if ((int) $consultation->child_id !== (int) $data['child_id']) {
                    throw ValidationException::withMessages(['consultation_id' => 'The consultation must belong to the selected child.']);
                }
            }
            if (! empty($data['assessment_age_group_id'])) {
                $ageGroup = AssessmentAgeGroup::query()->findOrFail($data['assessment_age_group_id']);
                if ((int) $ageGroup->assessment_tool_id !== (int) $data['assessment_tool_id']) {
                    throw ValidationException::withMessages(['assessment_age_group_id' => 'The age group must belong to the selected tool.']);
                }
            }
            if (! empty($data['assigned_to'])) {
                $this->assertAssessorQualified((int) $data['assessment_tool_id'], (int) $data['assigned_to'], 'assigned_to');
            }
        }
        if ($resource === 'assessment_age_groups' && isset($data['from_months'], $data['to_months']) && $data['to_months'] < $data['from_months']) {
            throw ValidationException::withMessages(['to_months' => 'The age range must end at or after it starts.']);
        }
        if ($resource === 'assessment_tools' && isset($data['min_age_months'], $data['max_age_months']) && $data['max_age_months'] < $data['min_age_months']) {
            throw ValidationException::withMessages(['max_age_months' => 'The maximum age must be greater than or equal to the minimum age.']);
        }
        if ($resource === 'assessment_score_options' && isset($data['assessment_tool_id'], $data['symbol'])) {
            $query = AssessmentScoreOption::query()
                ->where('assessment_tool_id', $data['assessment_tool_id'])
                ->where('symbol', $data['symbol']);
            if (isset($data['id'])) {
                $query->where('id', '<>', $data['id']);
            }
            if ($query->exists()) {
                throw ValidationException::withMessages(['symbol' => 'This score symbol already exists for the selected tool.']);
            }
        }
        if ($resource === 'assessment_items' && isset($data['age_from_months'], $data['age_to_months']) && $data['age_to_months'] < $data['age_from_months']) {
            throw ValidationException::withMessages(['age_to_months' => 'The maximum age must be greater than or equal to the minimum age.']);
        }
        if ($resource === 'assessments' && ! empty($data['required_assessment_id'])) {
            $required = RequiredAssessment::query()->findOrFail($data['required_assessment_id']);
            foreach (['child_id', 'assessment_tool_id'] as $field) {
                if (isset($data[$field]) && (int) $required->{$field} !== (int) $data[$field]) {
                    throw ValidationException::withMessages([$field => 'The assessment must match its required assessment.']);
                }
            }
            if ($resource === 'assessments') {
                if (! empty($data['assessment_age_group_id'])) {
                    $ageGroup = AssessmentAgeGroup::query()->findOrFail($data['assessment_age_group_id']);
                    if ((int) $ageGroup->assessment_tool_id !== (int) $data['assessment_tool_id']) {
                        throw ValidationException::withMessages(['assessment_age_group_id' => 'The age group must belong to the selected tool.']);
                    }
                }
                if (! empty($data['booking_id'])) {
                    $booking = Booking::query()->findOrFail($data['booking_id']);
                    if ($booking->type !== 'assessment' || (int) $booking->child_id !== (int) $data['child_id']) {
                        throw ValidationException::withMessages(['booking_id' => 'The booking must be an assessment for the selected child.']);
                    }
                }
                $this->assertAssessorQualified((int) $data['assessment_tool_id'], (int) $data['assessor_id']);
            }
            if ($resource === 'recommendations' && ! empty($data['consultation_id'])) {
                $consultation = Consultation::query()->findOrFail($data['consultation_id']);
                if ((int) $consultation->child_id !== (int) $data['child_id']) {
                    throw ValidationException::withMessages(['consultation_id' => 'The consultation must belong to the selected child.']);
                }
            }
            if ($resource === 'iep_goals') {
                if (! empty($data['parent_goal_id'])) {
                    $parent = IepGoal::query()->findOrFail($data['parent_goal_id']);
                    if ((int) $parent->iep_plan_id !== (int) $data['iep_plan_id']) {
                        throw ValidationException::withMessages(['parent_goal_id' => 'The parent goal must belong to the selected plan.']);
                    }
                }
                if (! empty($data['assessment_item_id']) && ! empty($data['assessment_domain_id'])) {
                    $assessmentItem = AssessmentItem::query()->findOrFail($data['assessment_item_id']);
                    if ((int) $assessmentItem->assessment_domain_id !== (int) $data['assessment_domain_id']) {
                        throw ValidationException::withMessages(['assessment_domain_id' => 'The selected domain does not match the assessment item.']);
                    }
                }
            }
        }
        if ($resource === 'recommendations' && ! empty($data['assessment_id'])) {
            $assessment = Assessment::query()->findOrFail($data['assessment_id']);
            if (isset($data['child_id']) && (int) $assessment->child_id !== (int) $data['child_id']) {
                throw ValidationException::withMessages(['assessment_id' => 'The assessment must belong to the selected child.']);
            }
        }
        if (in_array($resource, ['reports', 'iep_plans'], true) && ! empty($data['assessment_id'])) {
            $assessment = Assessment::query()->findOrFail($data['assessment_id']);
            if (isset($data['child_id']) && (int) $assessment->child_id !== (int) $data['child_id']) {
                throw ValidationException::withMessages(['assessment_id' => 'The assessment must belong to the selected child.']);
            }
        }
    }

    private function calculateAssessmentScores(Assessment $assessment): void
    {
        $results = $assessment->results()->with(['item', 'scoreOption'])->get();
        abort_if($results->isEmpty(), 422, 'Record at least one item result before submitting.');
        $eligibleItems = AssessmentItem::query()
            ->where('assessment_tool_id', $assessment->assessment_tool_id)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($assessment): void {
                $query->whereNull('assessment_age_group_id')->orWhere('assessment_age_group_id', $assessment->assessment_age_group_id);
            })
            ->where(fn (Builder $query) => $query->whereNull('age_from_months')->orWhere('age_from_months', '<=', $assessment->chronological_age_months))
            ->where(fn (Builder $query) => $query->whereNull('age_to_months')->orWhere('age_to_months', '>=', $assessment->chronological_age_months))
            ->get();
        $maxScore = (float) $eligibleItems->sum('max_score');
        $totalScore = (float) $results->sum(fn (AssessmentResult $result) => $result->score ?? $result->scoreOption?->value ?? 0);
        $assessment->update([
            'total_score' => $totalScore,
            'max_score' => $maxScore,
            'percentage' => $maxScore > 0 ? round($totalScore / $maxScore * 100, 2) : 0,
            'submitted_at' => now(),
        ]);

        $resultsByItem = $results->keyBy('assessment_item_id');
        foreach ($eligibleItems->groupBy('assessment_domain_id') as $domainId => $domainItems) {
            $domainResults = $domainItems->map(fn (AssessmentItem $item) => $resultsByItem->get($item->id))->filter();
            $domainMax = (float) $domainItems->sum('max_score');
            $domainScore = (float) $domainResults->sum(fn (AssessmentResult $result) => $result->score ?? $result->scoreOption?->value ?? 0);
            $assessment->domainScores()->updateOrCreate(
                ['assessment_domain_id' => $domainId],
                [
                    'score' => $domainScore,
                    'max_score' => $domainMax,
                    'percentage' => $domainMax > 0 ? round($domainScore / $domainMax * 100, 2) : 0,
                    'mastered_count' => $domainResults->filter(fn (AssessmentResult $result) => $result->scoreOption?->outcome === 'mastered')->count(),
                    'emerging_count' => $domainResults->filter(fn (AssessmentResult $result) => $result->scoreOption?->outcome === 'emerging')->count(),
                    'not_mastered_count' => $domainResults->filter(fn (AssessmentResult $result) => $result->scoreOption?->outcome === 'not_mastered')->count(),
                ],
            );
        }
    }

    private function applyFilters(Builder $query, Request $request, string $resource): void
    {
        $model = $query->getModel();
        foreach (['assessment_tool_id', 'assessment_id', 'consultation_id', 'child_id', 'assessor_id', 'assigned_to', 'status', 'type', 'is_active'] as $key) {
            if ($request->filled($key) && $model->isFillable($key)) {
                $query->where($key, $request->query($key));
            }
        }
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $columns = match ($resource) {
                'assessment_tools' => ['code'],
                'assessment_age_groups', 'assessment_domains', 'assessment_items', 'assessment_score_options' => ['code', 'symbol'],
                'assessment_goals' => ['code'],
                'consultations' => ['summary', 'consultant_recommendations'],
                'required_assessments', 'assessments', 'reports' => ['reference', 'status'],
                'recommendations' => ['title', 'body'],
                'iep_plans' => ['title', 'status'],
                'iep_goals' => ['goal', 'baseline'],
                default => [],
            };
            $query->where(function (Builder $builder) use ($columns, $search): void {
                foreach ($columns as $column) {
                    $builder->orWhere($column, 'like', "%{$search}%");
                }
                foreach (self::TRANSLATABLE[$builder->getModel()::class] ?? [] as $field) {
                    $builder->orWhere($field, 'like', "%{$search}%");
                }
            });
        }
    }

    private function present(Model $record): array
    {
        $data = $record->toArray();
        foreach (self::TRANSLATABLE[$record::class] ?? [] as $field) {
            $data[$field.'_translations'] = (object) $record->getTranslations($field);
            $data[$field] = $record->getTranslation($field, app()->getLocale());
        }
        $relationLabels = [
            'tool' => ['tool_name', 'name'],
            'domain' => ['domain_name', 'name'],
            'parent' => ['parent_name', 'name'],
            'ageGroup' => ['age_group_name', 'name'],
            'goal' => ['goal_title', 'title'],
            'child' => ['child_name', 'first_name'],
            'consultant' => ['consultant_name', 'full_name'],
            'assignee' => ['assignee_name', 'full_name'],
            'assessor' => ['assessor_name', 'full_name'],
            'author' => ['author_name', 'full_name'],
            'creator' => ['creator_name', 'full_name'],
            'service' => ['service_name', 'name'],
            'program' => ['program_name', 'name'],
            'plan' => ['plan_title', 'title'],
            'responsibleEmployee' => ['responsible_employee_name', 'full_name'],
        ];
        foreach ($relationLabels as $relation => [$key, $attribute]) {
            if ($record->relationLoaded($relation) && $record->{$relation}) {
                $related = $record->{$relation};
                $data[$key] = method_exists($related, 'getTranslation') && $related->getAttribute($attribute) !== null
                    ? $related->getTranslation($attribute, app()->getLocale())
                    : ($related->{$attribute} ?? null);
            }
        }
        if ($record instanceof AssessmentTool && $record->relationLoaded('employees')) {
            $data['employee_ids'] = $record->employees->pluck('id')->all();
        }
        if ($record instanceof Assessment && $record->relationLoaded('results')) {
            $data['results'] = $record->results->map(fn (AssessmentResult $result) => [
                ...$result->toArray(),
                'item_code' => $result->item?->code,
                'item_title' => $result->item?->getTranslation('title', app()->getLocale()),
                'score_symbol' => $result->scoreOption?->symbol,
                'score_label' => $result->scoreOption?->getTranslation('label', app()->getLocale()),
                'domain_name' => $result->item?->domain?->getTranslation('name', app()->getLocale()),
            ])->all();
        }
        if ($record instanceof IepPlan && $record->relationLoaded('goals')) {
            $data['goals'] = $record->goals->map(fn (IepGoal $goal) => [
                ...$goal->toArray(),
                'domain_name' => $goal->domain?->getTranslation('name', app()->getLocale()),
                'item_title' => $goal->item?->getTranslation('title', app()->getLocale()),
            ])->all();
        }

        return $data;
    }

    private function model(string $resource): string
    {
        abort_unless(isset(self::MODELS[$resource]), 404);

        return self::MODELS[$resource];
    }

    private function authorize(Request $request, string $resource, string $action): void
    {
        abort_unless(isset(self::MODELS[$resource]), 404);
        abort_unless($request->user()?->can("{$resource}.{$action}"), 403);
    }

    private function syncEmployees(string $resource, Model $record, array $data): void
    {
        if ($resource === 'assessment_tools' && array_key_exists('employee_ids', $data)) {
            $record->employees()->sync($data['employee_ids']);
        }
    }

    private function assertAssessorQualified(int $toolId, int $employeeId, string $field = 'assessor_id'): void
    {
        $tool = AssessmentTool::query()->findOrFail($toolId);
        if ($tool->employees()->exists() && ! $tool->employees()->whereKey($employeeId)->exists()) {
            throw ValidationException::withMessages([$field => 'The employee is not qualified for this assessment tool.']);
        }
    }

    private function isInUse(string $resource, int $id): bool
    {
        return match ($resource) {
            'assessment_tools' => Assessment::query()->where('assessment_tool_id', $id)->exists()
                || RequiredAssessment::query()->where('assessment_tool_id', $id)->exists()
                || Booking::query()->where('assessment_tool_id', $id)->exists()
                || AssessmentAgeGroup::query()->where('assessment_tool_id', $id)->exists()
                || AssessmentDomain::query()->where('assessment_tool_id', $id)->exists()
                || AssessmentGoal::query()->where('assessment_tool_id', $id)->exists()
                || AssessmentItem::query()->where('assessment_tool_id', $id)->exists()
                || AssessmentScoreOption::query()->where('assessment_tool_id', $id)->exists(),
            'assessment_age_groups' => Assessment::query()->where('assessment_age_group_id', $id)->exists()
                || RequiredAssessment::query()->where('assessment_age_group_id', $id)->exists()
                || AssessmentGoal::query()->where('assessment_age_group_id', $id)->exists()
                || AssessmentItem::query()->where('assessment_age_group_id', $id)->exists(),
            'assessment_domains' => AssessmentGoal::query()->where('assessment_domain_id', $id)->exists()
                || AssessmentItem::query()->where('assessment_domain_id', $id)->exists()
                || AssessmentResult::query()->whereHas('item', fn (Builder $query) => $query->where('assessment_domain_id', $id))->exists()
                || IepGoal::query()->where('assessment_domain_id', $id)->exists()
                || AssessmentDomainScore::query()->where('assessment_domain_id', $id)->exists(),
            'assessment_goals' => AssessmentItem::query()->where('assessment_goal_id', $id)->exists(),
            'assessment_score_options' => AssessmentResult::query()->where('assessment_score_option_id', $id)->exists(),
            'consultations' => RequiredAssessment::query()->where('consultation_id', $id)->exists()
                || Recommendation::query()->where('consultation_id', $id)->exists(),
            'required_assessments' => Assessment::query()->where('required_assessment_id', $id)->exists(),
            default => false,
        };
    }

    private function optionLabel(Model $record): string
    {
        foreach (['name', 'title', 'label', 'code', 'symbol', 'goal'] as $attribute) {
            if (! $record->getAttribute($attribute)) {
                continue;
            }

            return method_exists($record, 'getTranslation')
                ? (string) $record->getTranslation($attribute, app()->getLocale())
                : (string) $record->getAttribute($attribute);
        }

        return (string) $record->getKey();
    }

    private function reference(string $prefix): string
    {
        do {
            $reference = $prefix.'-'.strtoupper(Str::random(8));
        } while (DB::table(match ($prefix) {
            'ASM' => 'assessments',
            'RPT' => 'reports',
            default => throw new \LogicException('Unknown reference prefix.'),
        })->where('reference', $reference)->exists());

        return $reference;
    }
}

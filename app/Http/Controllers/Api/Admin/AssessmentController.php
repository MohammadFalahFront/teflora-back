<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Appointment\AppointmentPaymentRequest;
use App\Http\Requests\Admin\Appointment\AppointmentReasonRequest;
use App\Http\Requests\Admin\Assessment\AssessmentFeeRequest;
use App\Http\Requests\Admin\Assessment\AssessmentIndexRequest;
use App\Http\Requests\Admin\Assessment\AssessmentSlotsRequest;
use App\Http\Requests\Admin\Assessment\BookAssessmentRequest;
use App\Http\Requests\Admin\Assessment\FinishAssessmentRequest;
use App\Http\Requests\Admin\Assessment\RescheduleAssessmentRequest;
use App\Http\Requests\Admin\Assessment\SaveAnswersRequest;
use App\Http\Requests\Admin\Assessment\StartAssessmentRequest;
use App\Http\Requests\Admin\Assessment\TransferAssessmentRequest;
use App\Http\Requests\Admin\Assessment\WaitingIndexRequest;
use App\Http\Resources\AssessmentResource;
use App\Http\Resources\ChildResource;
use App\Http\Resources\WaitingAssessmentResource;
use App\Models\Assessment;
use App\Services\AssessmentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    public function __construct(private readonly AssessmentService $service) {}

    public function index(AssessmentIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listFor($request->user(), $request->validated()), null, AssessmentResource::class);
    }

    public function waiting(WaitingIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->waiting($request->validated()), null, WaitingAssessmentResource::class);
    }

    public function slots(AssessmentSlotsRequest $request): JsonResponse
    {
        $data = $request->validated();

        return ApiResponse::success([
            'times' => $this->service->freeTimes((int) $data['specialist_id'], $data['date'], $data['ignore_assessment_id'] ?? null),
            'minutes' => (int) config('booking.assessment_minutes'),
        ]);
    }

    public function store(BookAssessmentRequest $request): JsonResponse
    {
        return ApiResponse::created(new AssessmentResource($this->service->book($request->validated(), $request->user())));
    }

    public function show(Request $request, Assessment $assessment): JsonResponse
    {
        $this->service->ensureCanView($assessment, $request->user());

        return ApiResponse::success($this->payload($request, $assessment));
    }

    public function reschedule(RescheduleAssessmentRequest $request, Assessment $assessment): JsonResponse
    {
        $data = $request->validated();

        return ApiResponse::updated(new AssessmentResource($this->service->reschedule($assessment, $data['starts_at'], $data['specialist_id'] ?? null, $request->user())));
    }

    public function postpone(AppointmentReasonRequest $request, Assessment $assessment): JsonResponse
    {
        return ApiResponse::updated(new AssessmentResource($this->service->postpone($assessment, $request->validated('reason'), $request->user())));
    }

    public function cancel(AppointmentReasonRequest $request, Assessment $assessment): JsonResponse
    {
        return ApiResponse::updated(new AssessmentResource($this->service->cancel($assessment, $request->validated('reason'), $request->user())));
    }

    public function missed(AppointmentReasonRequest $request, Assessment $assessment): JsonResponse
    {
        $this->service->markMissed($assessment, $request->validated('reason'), $request->user());

        return ApiResponse::updated($this->payload($request, $assessment->refresh()));
    }

    public function transfer(TransferAssessmentRequest $request, Assessment $assessment): JsonResponse
    {
        return ApiResponse::updated(new AssessmentResource($this->service->transfer($assessment, (int) $request->validated('specialist_id'), $request->user())));
    }

    public function start(StartAssessmentRequest $request, Assessment $assessment): JsonResponse
    {
        $data = $request->validated();
        $this->service->start($assessment, $data['mode'], $data['color'], $request->user());

        return ApiResponse::updated($this->payload($request, $assessment->refresh(), true));
    }

    public function resume(Request $request, Assessment $assessment): JsonResponse
    {
        $this->service->resume($assessment, $request->user());

        return ApiResponse::updated($this->payload($request, $assessment->refresh(), true));
    }

    /** The questions with their answers so far. */
    public function form(Request $request, Assessment $assessment): JsonResponse
    {
        $this->service->ensureCanView($assessment, $request->user());

        return ApiResponse::success($this->payload($request, $assessment, true));
    }

    public function answers(SaveAnswersRequest $request, Assessment $assessment): JsonResponse
    {
        $this->service->saveAnswers($assessment, $request->validated('answers'), $request->user());

        return ApiResponse::updated($this->payload($request, $assessment->refresh(), true));
    }

    public function finish(FinishAssessmentRequest $request, Assessment $assessment): JsonResponse
    {
        $data = $request->validated();
        $this->service->finish($assessment, array_map('intval', $data['level_ids']), $data['close'] ?? null, $request->user());

        return ApiResponse::updated($this->payload($request, $assessment->refresh()));
    }

    public function result(Request $request, Assessment $assessment): JsonResponse
    {
        $this->service->ensureCanView($assessment, $request->user());

        return ApiResponse::success([
            'assessment' => new AssessmentResource($this->service->show($assessment)),
            'remaining_levels' => $this->service->remainingLevels($assessment),
            ...$this->service->result($assessment),
        ]);
    }

    public function payment(AppointmentPaymentRequest $request, Assessment $assessment): JsonResponse
    {
        $this->service->setPayment($assessment, $request->validated('method'), $request->user(), $request->validated('fee'), $request->has('fee'));

        return ApiResponse::updated($this->payload($request, $assessment->refresh()));
    }

    public function fee(AssessmentFeeRequest $request, Assessment $assessment): JsonResponse
    {
        $this->service->setFee($assessment, $request->validated('fee'));

        return ApiResponse::updated($this->payload($request, $assessment->refresh()));
    }

    private function payload(Request $request, Assessment $assessment, bool $withForm = false): array
    {
        $assessment = $this->service->show($assessment);
        $child = $assessment->child?->load(['guardian:id,name,email,phone']);

        return [
            'assessment' => new AssessmentResource($assessment),
            'child' => $child ? new ChildResource($child) : null,
            'can' => $this->service->abilities($assessment, $request->user()),
            'start_options' => $this->service->startOptions($assessment),
            'remaining_levels' => $this->service->remainingLevels($assessment),
            ...($withForm ? ['levels' => $this->service->form($assessment)] : []),
        ];
    }
}

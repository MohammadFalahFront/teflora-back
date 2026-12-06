<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DepartmentRequest;
use App\Http\Requests\Admin\DirectoryIndexRequest;
use App\Http\Requests\Admin\EmployeeRequest;
use App\Http\Requests\Admin\PositionRequest;
use App\Http\Requests\Admin\ShiftRequest;
use App\Http\Resources\DepartmentResource;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\EmployeeSummaryResource;
use App\Http\Resources\PositionResource;
use App\Http\Resources\ShiftResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Shift;
use App\Services\OrganizationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrganizationController extends Controller
{
    public function __construct(private readonly OrganizationService $service) {}

    public function departments(DirectoryIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->departments($request->validated()), null, DepartmentResource::class);
    }

    public function departmentOptions(): JsonResponse
    {
        return ApiResponse::success(DepartmentResource::collection($this->service->departmentOptions()));
    }

    public function department(Department $department): JsonResponse
    {
        return ApiResponse::success(new DepartmentResource($this->service->department($department)));
    }

    public function storeDepartment(DepartmentRequest $request): JsonResponse
    {
        return ApiResponse::created(new DepartmentResource($this->service->createDepartment($request->validated())));
    }

    public function updateDepartment(DepartmentRequest $request, Department $department): JsonResponse
    {
        return ApiResponse::updated(new DepartmentResource($this->service->updateDepartment($department, $request->validated())));
    }

    public function destroyDepartment(Department $department): JsonResponse
    {
        $this->service->deleteDepartment($department);

        return ApiResponse::deleted();
    }

    public function positions(DirectoryIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->positions($request->validated()), null, PositionResource::class);
    }

    public function positionOptions(): JsonResponse
    {
        return ApiResponse::success(PositionResource::collection($this->service->positionOptions()));
    }

    public function position(Position $position): JsonResponse
    {
        return ApiResponse::success(new PositionResource($this->service->position($position)));
    }

    public function storePosition(PositionRequest $request): JsonResponse
    {
        return ApiResponse::created(new PositionResource($this->service->createPosition($request->validated())));
    }

    public function updatePosition(PositionRequest $request, Position $position): JsonResponse
    {
        return ApiResponse::updated(new PositionResource($this->service->updatePosition($position, $request->validated())));
    }

    public function destroyPosition(Position $position): JsonResponse
    {
        $this->service->deletePosition($position);

        return ApiResponse::deleted();
    }

    public function shifts(DirectoryIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->shifts($request->validated()), null, ShiftResource::class);
    }

    public function shiftOptions(): JsonResponse
    {
        return ApiResponse::success(ShiftResource::collection($this->service->shiftOptions()));
    }

    public function shift(Shift $shift): JsonResponse
    {
        return ApiResponse::success(new ShiftResource($this->service->shift($shift)));
    }

    public function storeShift(ShiftRequest $request): JsonResponse
    {
        return ApiResponse::created(new ShiftResource($this->service->createShift($request->validated())));
    }

    public function updateShift(ShiftRequest $request, Shift $shift): JsonResponse
    {
        return ApiResponse::updated(new ShiftResource($this->service->updateShift($shift, $request->validated())));
    }

    public function destroyShift(Shift $shift): JsonResponse
    {
        $this->service->deleteShift($shift);

        return ApiResponse::deleted();
    }

    public function employees(DirectoryIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->employees($request->validated()), null, EmployeeSummaryResource::class);
    }

    public function employeeOptions(): JsonResponse
    {
        $options = $this->service->employeeOptions()->map(fn (Employee $employee) => [
            'id' => $employee->id,
            'employee_no' => $employee->employee_no,
            'name' => $employee->user?->name,
        ]);

        return ApiResponse::success($options);
    }

    public function employee(Employee $employee): JsonResponse
    {
        return ApiResponse::success(new EmployeeResource($this->service->employee($employee)));
    }

    public function storeEmployee(EmployeeRequest $request): JsonResponse
    {
        return ApiResponse::created(new EmployeeResource($this->service->createEmployee($request->validated(), $request->user())));
    }

    public function updateEmployee(EmployeeRequest $request, Employee $employee): JsonResponse
    {
        return ApiResponse::updated(new EmployeeResource($this->service->updateEmployee($employee, $request->validated(), $request->user())));
    }

    public function destroyEmployee(Employee $employee): JsonResponse
    {
        $this->service->deleteEmployee($employee);

        return ApiResponse::deleted();
    }
}

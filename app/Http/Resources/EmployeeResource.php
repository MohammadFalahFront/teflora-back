<?php

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Request;

/** @mixin Employee */
class EmployeeResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'employee_no' => $this->employee_no,
            ...$this->translated('full_name'),
            ...$this->translated('title'),
            'email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'phone' => $this->whenLoaded('user', fn () => $this->user?->phone),
            'user_status' => $this->whenLoaded('user', fn () => $this->user?->status?->value),
            'roles' => $this->whenLoaded('user', fn () => $this->user?->roles->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'display_name' => $role->getTranslation('display_name', app()->getLocale()),
            ])->values()),
            'department_id' => $this->department_id,
            'department_name' => $this->whenLoaded('department', fn () => $this->department?->getTranslation('name', app()->getLocale())),
            'position_id' => $this->position_id,
            'position_name' => $this->whenLoaded('position', fn () => $this->position?->getTranslation('name', app()->getLocale())),
            'shift_id' => $this->shift_id,
            'shift_name' => $this->whenLoaded('shift', fn () => $this->shift?->getTranslation('name', app()->getLocale())),
            'specialization_id' => $this->specialization_id,
            'specialization_name' => $this->whenLoaded('specialization', fn () => $this->specialization?->getTranslation('name', app()->getLocale())),
            'direct_manager_id' => $this->direct_manager_id,
            'direct_manager_name' => $this->whenLoaded('manager', fn () => $this->manager?->user?->name),
            'specialization_ids' => $this->whenLoaded('specializations', fn () => $this->specializations->pluck('id')->values()),
            'department_ids' => $this->whenLoaded('departments', fn () => $this->departments->pluck('id')->values()),
            'specialization_names' => $this->whenLoaded('specializations', fn () => $this->specializations
                ->map(fn ($specialization) => $specialization->getTranslation('name', app()->getLocale()))
                ->values()),
            'department_names' => $this->whenLoaded('departments', fn () => $this->departments
                ->map(fn ($department) => $department->getTranslation('name', app()->getLocale()))
                ->values()),
            'is_therapist' => $this->is_therapist,
            'is_consultant' => $this->is_consultant,
            'work_types' => $this->work_types,
            'serves_age_from_months' => $this->serves_age_from_months,
            'serves_age_to_months' => $this->serves_age_to_months,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'nationality' => $this->nationality,
            'national_id' => $this->national_id,
            'marital_status' => $this->marital_status,
            'address' => $this->address,
            'city' => $this->city,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'license_no' => $this->license_no,
            'license_expires_at' => $this->license_expires_at?->toDateString(),
            'qualification' => $this->qualification,
            'years_of_experience' => $this->years_of_experience,
            'hire_date' => $this->hire_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'contract_type' => $this->contract_type,
            'basic_salary' => $this->basic_salary,
            'iban' => $this->iban,
            'annual_leave_balance' => $this->annual_leave_balance,
            'max_caseload' => $this->max_caseload,
            'status' => $this->status,
            'show_on_website' => $this->show_on_website,
            ...$this->translated('bio'),
            'notes' => $this->notes,
            ...$this->timestamps(),
        ];
    }
}

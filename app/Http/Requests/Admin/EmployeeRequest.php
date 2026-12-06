<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $employee = $this->route('employee');
        $userId = $employee?->user_id;
        $employeeId = $employee?->id;

        return [
            'user' => [$creating ? 'required' : 'sometimes', 'array'],
            'user.name' => ['sometimes', 'string', 'max:255'],
            'user.email' => [$creating ? 'required' : 'sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'user.phone' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($userId)],
            'user.password' => [$creating ? 'required' : 'sometimes', 'string', Password::min(8), 'confirmed'],
            'user.password_confirmation' => [$creating ? 'required_with:user.password' : 'sometimes', 'string'],
            'user.status' => ['sometimes', Rule::enum(UserStatus::class)],
            'user.locale' => ['sometimes', Rule::in(['ar', 'en'])],
            'user.roles' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'user.roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')],
            'employee_no' => [$creating ? 'required' : 'sometimes', 'string', 'max:30', Rule::unique('employees', 'employee_no')->ignore($employeeId)],
            'full_name' => [$creating ? 'required' : 'sometimes', 'array'],
            'full_name.ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'full_name.en' => ['nullable', 'string', 'max:100'],
            'title' => ['sometimes', 'nullable', 'array'],
            'title.ar' => ['nullable', 'string', 'max:100'],
            'title.en' => ['nullable', 'string', 'max:100'],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'position_id' => ['sometimes', 'nullable', 'integer', 'exists:positions,id'],
            'shift_id' => ['sometimes', 'nullable', 'integer', 'exists:shifts,id'],
            'specialization_id' => ['sometimes', 'nullable', 'integer', 'exists:specializations,id'],
            'direct_manager_id' => ['sometimes', 'nullable', 'integer', 'exists:employees,id', Rule::notIn([$employeeId])],
            'specialization_ids' => ['sometimes', 'array'],
            'specialization_ids.*' => ['integer', 'distinct', 'exists:specializations,id'],
            'department_ids' => ['sometimes', 'array'],
            'department_ids.*' => ['integer', 'distinct', 'exists:departments,id'],
            'is_therapist' => ['sometimes', 'boolean'],
            'is_consultant' => ['sometimes', 'boolean'],
            'work_types' => ['sometimes', 'array'],
            'work_types.*' => ['string', Rule::in(['consultation', 'assessment'])],
            'serves_age_from_months' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1200'],
            'serves_age_to_months' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1200'],
            'gender' => ['sometimes', 'nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:50'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('employees', 'national_id')->ignore($employeeId)],
            'marital_status' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'license_no' => ['sometimes', 'nullable', 'string', 'max:50'],
            'license_expires_at' => ['sometimes', 'nullable', 'date'],
            'qualification' => ['sometimes', 'nullable', 'string', 'max:255'],
            'years_of_experience' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:255'],
            'hire_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
            'contract_type' => ['sometimes', 'nullable', 'string', 'max:20'],
            'basic_salary' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'iban' => ['sometimes', 'nullable', 'string', 'max:34'],
            'annual_leave_balance' => ['sometimes', 'numeric', 'min:0'],
            'max_caseload' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:255'],
            'status' => ['sometimes', Rule::in(['active', 'inactive', 'on_leave', 'terminated'])],
            'show_on_website' => ['sometimes', 'boolean'],
            'bio' => ['sometimes', 'nullable', 'array'],
            'bio.ar' => ['nullable', 'string', 'max:5000'],
            'bio.en' => ['nullable', 'string', 'max:5000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ];
    }
}

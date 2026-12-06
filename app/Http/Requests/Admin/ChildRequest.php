<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $child = $this->route('child');

        return [
            'file_no' => [$creating ? 'required' : 'sometimes', 'string', 'max:30', Rule::unique('children', 'file_no')->ignore($child?->id)],
            'first_name' => [$creating ? 'required' : 'sometimes', 'array'],
            'first_name.ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'first_name.en' => ['nullable', 'string', 'max:100'],
            'last_name' => [$creating ? 'required' : 'sometimes', 'array'],
            'last_name.ar' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'last_name.en' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => [$creating ? 'required' : 'sometimes', 'date', 'before_or_equal:today'],
            'gender' => [$creating ? 'required' : 'sometimes', 'in:male,female'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('children', 'national_id')->ignore($child?->id)],
            'guardians' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'guardians.*.guardian_id' => ['required_with:guardians', 'integer', 'distinct', 'exists:guardians,id'],
            'guardians.*.relationship' => ['required_with:guardians', 'string', 'max:20'],
            'guardians.*.is_primary' => ['sometimes', 'boolean'],
            'guardians.*.can_pickup' => ['sometimes', 'boolean'],
            'guardians.*.receives_notifications' => ['sometimes', 'boolean'],
            'birth_place' => ['sometimes', 'nullable', 'string', 'max:100'],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:50'],
            'primary_diagnosis' => ['sometimes', 'nullable', 'string', 'max:255'],
            'secondary_diagnoses' => ['sometimes', 'nullable', 'array'],
            'secondary_diagnoses.*' => ['string', 'max:255'],
            'diagnosis_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'diagnosed_by' => ['sometimes', 'nullable', 'string', 'max:255'],
            'severity_level' => ['sometimes', 'nullable', 'string', 'max:20'],
            'blood_type' => ['sometimes', 'nullable', 'string', 'max:5'],
            'allergies' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'medications' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'medical_conditions' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'dietary_restrictions' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'primary_language' => ['sometimes', 'string', 'max:20'],
            'communication_method' => ['sometimes', 'nullable', 'string', 'max:30'],
            'behavior_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'likes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'dislikes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'previous_services' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'current_school' => ['sometimes', 'nullable', 'string', 'max:255'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:30'],
            'needs_transport' => ['sometimes', 'boolean'],
            'photo_consent' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'in:pending,active,inactive,graduated,withdrawn'],
            'joined_at' => ['sometimes', 'nullable', 'date'],
            'left_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:joined_at'],
            'leave_reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}

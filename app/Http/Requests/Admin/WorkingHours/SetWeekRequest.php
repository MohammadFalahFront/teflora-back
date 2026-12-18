<?php

namespace App\Http\Requests\Admin\WorkingHours;

use Illuminate\Foundation\Http\FormRequest;

/** The whole week at once; an empty list clears it. Times on the hour or half hour (consultations are 30 minutes). */
class SetWeekRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        $time = 'regex:/^([01]\d|2[0-3]):(00|30)$/';

        return [
            'hours' => ['present', 'array', 'max:50'],
            'hours.*.weekday' => ['required', 'integer', 'between:0,6'],
            'hours.*.start_time' => ['required', 'string', $time],
            'hours.*.end_time' => ['required', 'string', $time, function (string $attribute, mixed $value, \Closure $fail) {
                // "HH:MM" strings of equal length compare in time order.
                $start = $this->input(str_replace('end_time', 'start_time', $attribute));
                if (is_string($start) && is_string($value) && $value <= $start) {
                    $fail(__('messages.schedule.end_after_start'));
                }
            }],
        ];
    }
}

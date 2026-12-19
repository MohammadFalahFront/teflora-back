<?php

namespace App\Services;

use App\Models\Setting;

/** The consultation and assessment fees, copied onto each appointment / assessment when it is booked. */
class BookingSettingsService
{
    public function get(): array
    {
        return [
            'consultation_fee' => Setting::get('booking.consultation_fee'),
            'assessment_fee' => Setting::get('booking.assessment_fee'),
            'currency' => Setting::get('booking.currency', 'JOD'),
            'slot_minutes' => (int) config('booking.slot_minutes'),
            'horizon_days' => (int) config('booking.horizon_days'),
            'parent_change_hours' => (int) config('booking.parent_change_hours'),
            'reminder_hours' => (int) config('booking.reminder_hours'),
            'timezone' => config('booking.timezone'),
        ];
    }

    public function update(array $data): array
    {
        Setting::put('booking.consultation_fee', isset($data['consultation_fee']) ? round((float) $data['consultation_fee'], 2) : null);
        if (array_key_exists('assessment_fee', $data)) {
            Setting::put('booking.assessment_fee', isset($data['assessment_fee']) ? round((float) $data['assessment_fee'], 2) : null);
        }
        Setting::put('booking.currency', strtoupper($data['currency'] ?? 'JOD'));

        return $this->get();
    }
}

<?php

return [
    'greeting' => 'Hello :name,',
    'salutation' => 'The Teflora team',
    'consultation_request' => [
        'note' => 'Note from the team: :note',
        'accepted' => [
            'subject' => 'Your consultation request was accepted',
            'line' => 'Your consultation request (:reference) for :child was accepted.',
            'next' => 'Sign in to the parent portal to choose the consultation time.',
        ],
        'rejected' => [
            'subject' => 'About your consultation request',
            'line' => 'We are sorry, your consultation request (:reference) for :child was not accepted. You can send a new request at any time.',
        ],
    ],
    'appointment' => [
        'reason' => 'Reason: :reason',
        'booked' => ['subject' => 'Your consultation is booked', 'line' => 'The consultation (:reference) for :child is booked on :date at :time.'],
        'rescheduled' => ['subject' => 'Your consultation time changed', 'line' => 'The consultation (:reference) for :child is now on :date at :time.'],
        'cancelled' => ['subject' => 'Your consultation was cancelled', 'line' => 'The consultation (:reference) for :child on :date at :time was cancelled.', 'next' => 'You can book a new time in the parent portal.'],
        'postponed' => ['subject' => 'Your consultation was postponed', 'line' => 'The consultation (:reference) for :child on :date at :time was postponed.', 'next' => 'Please choose a new time in the parent portal.'],
        'missed' => ['subject' => 'Missed consultation', 'line' => 'The consultation (:reference) for :child on :date at :time was missed.', 'next' => 'You can book a new time in the parent portal.'],
        'reminder' => ['subject' => 'Consultation reminder', 'line' => 'A reminder of the consultation (:reference) for :child on :date at :time.'],
    ],
];

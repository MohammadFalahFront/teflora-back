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
    'consultation' => [
        'completed' => [
            'subject' => 'Your consultation result is ready',
            'line' => 'The consultation for :child (:reference) is finished; its result and the consultant\'s recommendations are now available.',
            'next' => 'Sign in to the parent portal to read the result.',
            'assessment' => 'The consultant recommends a Milestone assessment for your child; we will contact you to set its time.',
        ],
    ],
    'assessment' => [
        'booked' => ['subject' => 'Milestone assessment appointment', 'line' => 'A Milestone assessment (:reference) for :child is set for :date at :time.'],
        'rescheduled' => ['subject' => 'Assessment time changed', 'line' => 'The assessment for :child (:reference) is now on :date at :time.'],
        'cancelled' => ['subject' => 'Assessment cancelled', 'line' => 'The assessment for :child (:reference) on :date at :time was cancelled.'],
        'postponed' => ['subject' => 'Assessment postponed', 'line' => 'The assessment for :child (:reference) on :date at :time was postponed.', 'next' => 'We will contact you to set the new time.'],
        'missed' => ['subject' => 'Assessment missed', 'line' => 'The assessment for :child (:reference) on :date at :time was missed.', 'next' => 'We will contact you to set a new time.'],
        'reminder' => ['subject' => 'Assessment reminder', 'line' => 'A reminder of the Milestone assessment for :child (:reference) on :date at :time.'],
        'result_completed' => ['subject' => 'Milestone assessment result ready', 'line' => 'The assessment of :child (:reference) is finished with all its levels.', 'next' => 'Sign in to the parent portal to see the result, the chart, and the strengths and needs.'],
        'result_finished' => ['subject' => 'Milestone assessment result ready', 'line' => 'The assessment of :child (:reference) is finished.', 'next' => 'Sign in to the parent portal to see the result, the chart, and the strengths and needs.'],
        'result_incomplete' => ['subject' => 'Partial Milestone assessment result', 'line' => 'Part of the levels of :child\'s assessment (:reference) are done; the rest will follow.', 'next' => 'You can see the result of the done levels in the parent portal.'],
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

    'report' => [
        'ready' => ['subject' => 'The case report is ready', 'line' => 'The case report of :child (:reference) is ready.'],
        'updated' => ['subject' => 'The case report was updated', 'line' => 'The case report of :child (:reference) was updated and approved again.'],
        'next' => 'You can read it and save it as PDF in the parents portal.',
    ],
    'support_message' => [
        'replied' => [
            'subject' => 'Reply to your message (:reference)',
            'line' => 'The Teflora team replied to your message ":subject" (:reference):',
            'next' => 'You can read the reply in the parent portal.',
        ],
    ],
];

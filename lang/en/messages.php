<?php

return [
    // generic
    'success' => 'Done successfully',
    'created' => 'Created successfully',
    'updated' => 'Updated successfully',
    'deleted' => 'Deleted successfully',
    'error' => 'Something went wrong',

    // errors
    'validation_failed' => 'The given data is invalid',
    'unauthenticated' => 'Please sign in first',
    'forbidden' => 'You are not allowed to do this',
    'not_found' => 'The requested item was not found',
    'method_not_allowed' => 'Request method not allowed',
    'too_many_requests' => 'Too many requests, try again shortly',
    'server_error' => 'Server error, please try again later',

    // ---- module messages: one array per module, keyed by reason ----
    'auth' => [
        'registered' => 'Account created successfully',
        'logged_in' => 'Signed in successfully',
        'logged_out' => 'Signed out successfully',
        'invalid_credentials' => 'The email or password is incorrect',
        'too_many_attempts' => 'Too many sign-in attempts. Try again in :seconds seconds',
        'account_inactive' => 'Your account is not active',
    ],
    'users' => [
        'cannot_delete_self' => 'You cannot delete your own account',
        'cannot_deactivate_self' => 'You cannot deactivate your own account',
        'super_admin_only' => 'Only a super admin can do this',
        'roles_not_allowed' => 'Parent accounts cannot hold roles or a specialization',
    ],
    'roles' => [
        'super_admin_label' => 'Super admin',
        'system_role' => 'This is a system role and cannot be changed or deleted',
        'in_use' => 'This role is still assigned to users. Move them to another role first',
        'permissions_not_owned' => 'You cannot grant permissions you do not have',
    ],
    'families' => [
        'guardian_has_children' => 'This guardian still has children on file. Move or delete the children first',
        'attachments_limit' => 'A child can have at most :max attachments',
    ],
    'visitor_requests' => [
        'received' => 'Thank you! We received your request and will contact you soon',
    ],
    'milestone' => [
        'domain_in_use' => 'This domain still holds milestones. Move or delete them first',
    ],
    'schedule' => [
        'not_consultant' => 'This employee is not allowed to conduct consultations',
        'overlap' => 'Two time ranges on the same day overlap',
        'day_off_exists' => 'This date is already a day off',
        'end_after_start' => 'The end time must be after the start time',
    ],
    'consultations' => [
        'open_request_exists' => 'This child already has an open consultation request',
        'already_reviewed' => 'This request has already been answered',
        'not_yours' => 'This consultation belongs to another consultant',
        'no_access' => 'You have no access to consultations',
        'too_early' => 'A consultation can be started at most :minutes minutes before its time',
        'wrong_status' => 'This action does not fit the consultation\'s current status',
        'empty_result' => 'Write at least one part of the consultation result',
    ],
    'assessments' => [
        'not_yours' => 'This assessment belongs to another specialist',
        'no_access' => 'You have no access to assessments',
        'not_specialist' => 'This user is not an assessment specialist',
        'open_exists' => 'The child already has an assessment that is not over',
        'wrong_status' => 'This action does not fit the assessment\'s current status',
        'too_early' => 'An assessment can be started at most :minutes minutes before its time',
        'slot_unavailable' => 'The specialist has something else at this time',
        'consultation_mismatch' => 'This consultation belongs to another child',
        'nothing_to_continue' => 'The child has no earlier assessment to continue',
        'color_used' => 'This is the color of the child\'s last assessment; pick another one',
        'item_locked' => 'This question\'s answer cannot be changed',
        'bad_score' => 'This answer is not allowed for this question',
        'level_done' => 'This level is already done',
        'unanswered' => ':count questions of this level are not answered yet',
        'decision_required' => 'Levels are left: close the assessment or continue it later',
    ],
    'booking' => [
        'not_bookable' => 'This request is not waiting for a booking',
        'slot_unavailable' => 'This time is no longer available, please pick another',
        'too_late' => 'Appointments can only be changed or cancelled up to :hours hours before',
        'wrong_status' => 'This action does not fit the appointment\'s current status',
        'not_started' => 'A no-show can only be recorded after the appointment time',
        'past_time' => 'The time must be in the future',
        'custom_request_exists' => 'A custom time request is already waiting for the center',
        'custom_request_handled' => 'This request has already been handled',
    ],

    'reports' => [
        'nothing_picked' => 'Pick at least one consultation or assessment for the report',
        'bad_items' => 'Some of what you picked is not a finished consultation or an assessment with a result for this child',
        'locked' => 'The report is approved and locked; unlock it first to edit it',
        'not_final' => 'The report is not approved',
        'already_sent' => 'A report sent to the parent cannot be deleted',
        'finalized' => 'The report was approved and sent to the parent',
        'unlocked' => 'The report was unlocked; the parent keeps the last approved copy',
        'role_consultant' => 'Consultant',
        'role_specialist' => 'Assessment specialist',
    ],
];

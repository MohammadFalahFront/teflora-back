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
];

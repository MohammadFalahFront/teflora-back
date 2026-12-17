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
        'roles_not_allowed' => 'Parent accounts cannot hold dashboard roles',
    ],
    'roles' => [
        'system_role' => 'This is a system role and cannot be changed or deleted',
        'in_use' => 'This role is still assigned to users. Move them to another role first',
        'permissions_not_owned' => 'You cannot grant permissions you do not have',
    ],
    'organization' => [
        'in_use' => 'This :resource is assigned to employees or other records and cannot be deleted',
        'role_not_grantable' => 'You cannot assign this role to the employee',
        'position_cycle' => 'A position cannot report to itself or one of its descendants',
    ],
    'families' => [
        'guardian_unavailable' => 'The selected guardian is unavailable',
        'primary_guardian_required' => 'At least one primary guardian is required',
        'child_required_for_conversion' => 'Choose a child record before converting this request',
        'child_unavailable' => 'The selected child record is unavailable',
    ],
    'scheduling' => [
        'hours_scope' => 'Working hours must belong to either an employee or a shift, not both',
        'in_use' => 'This :resource is still in use and cannot be deleted',
        'slot_unavailable' => 'The selected time slot is unavailable',
        'slot_capacity' => 'The selected time slot has reached capacity',
        'booking_conflict' => 'This booking conflicts with another appointment',
        'holiday' => 'The selected time falls on a holiday',
        'invalid_working_hours' => 'The selected time falls outside working hours',
    ],
];

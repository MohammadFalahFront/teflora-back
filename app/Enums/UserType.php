<?php

namespace App\Enums;

/** users.type — who the account belongs to. */
enum UserType: string
{
    case Employee = 'employee';
    case Parent = 'parent';

    /** Staff accounts can hold roles and enter the admin area (what they may do comes from their roles). */
    public function isStaff(): bool
    {
        return $this === self::Employee;
    }
}

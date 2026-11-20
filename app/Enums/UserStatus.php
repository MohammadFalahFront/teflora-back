<?php

namespace App\Enums;

/** users.status — only active accounts can sign in or use a token. */
enum UserStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
}

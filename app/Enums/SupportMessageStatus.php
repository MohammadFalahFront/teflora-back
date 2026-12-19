<?php

namespace App\Enums;

enum SupportMessageStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Replied = 'replied';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

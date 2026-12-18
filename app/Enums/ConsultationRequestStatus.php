<?php

namespace App\Enums;

enum ConsultationRequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';   // waiting for the parent to book
    case Booked = 'booked';       // has an active appointment
    case Rejected = 'rejected';
    case Closed = 'closed';       // the consultation took place

    /** A child may have one open request at a time; after a rejection the parent may apply again. */
    public static function open(): array
    {
        return [self::Pending->value, self::Accepted->value, self::Booked->value];
    }
}

<?php

namespace App\Enums\Employee;

enum BadgeEventStatus: string
{
    case Issued = 'issued';
    case Renewed = 'renewed';
    case Resubmitted = 'resubmitted';
    case Lost = 'lost';
    case Expired = 'expired';
    case Revoked = 'revoked';
}

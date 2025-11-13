<?php

namespace App\Enums\Badge;

enum BadgeEventType: string
{
    case Issued = 'issued';
    case Renewed = 'renewed';
    case Lost = 'lost';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case Resubmitted = 'resubmitted';
}

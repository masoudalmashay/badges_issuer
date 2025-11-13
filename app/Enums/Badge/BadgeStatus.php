<?php

namespace App\Enums\Badge;

enum BadgeStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';
    case Expired = 'expired';
    case Lost = 'lost';
    case Revoked = 'revoked';
}

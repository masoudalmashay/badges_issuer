<?php

namespace App\Enums\Request;

enum RequestStatus: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Pending = 'pending';
}

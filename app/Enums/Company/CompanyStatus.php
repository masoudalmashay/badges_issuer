<?php

namespace App\Enums\Company;

enum CompanyStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';
    case Expired = 'expired';
    case Rejected = 'rejected';
}

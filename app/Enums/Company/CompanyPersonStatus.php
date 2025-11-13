<?php

namespace App\Enums\Company;

enum CompanyPersonStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Pending = 'pending';
}

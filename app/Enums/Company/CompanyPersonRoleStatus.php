<?php

namespace App\Enums\Company;

enum CompanyPersonRoleStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Pending = 'pending';
}

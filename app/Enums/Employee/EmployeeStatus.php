<?php

namespace App\Enums\Employee;

enum EmployeeStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';
    case Revoked = 'revoked';
}

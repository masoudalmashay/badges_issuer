<?php

namespace App\Enums\Company;

enum ContractStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Expired = 'expired';
    case Rejected = 'rejected';
}

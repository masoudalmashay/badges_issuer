<?php

namespace App\Enums;

enum FinancialItemType: string
{
    case EMPLOYEE_BADGE = 'employee_badge';
    case ENTRY_USER_BADGE = 'entry_user_badge';
    case COMPANY_CONTRACT = 'company_contract';
}

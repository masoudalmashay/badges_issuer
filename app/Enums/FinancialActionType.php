<?php

namespace App\Enums;

enum FinancialActionType: string
{
    case NEW = 'new';
    case RENEW = 'renew';
    case LOST = 'lost';
    case REPLACEMENT = 'replacement';
}

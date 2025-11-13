<?php

namespace App\Enums\Request;

use App\Models\RequestType as ModelsRequestType;

enum RequestType: string
{
    // Company related
    case NewCompany = 'new_company';
    case EditCompany = 'edit_company';
    case ReplaceManager = 'replace_manager';
    case ReplaceAgent = 'replace_agent';
    case RenewContract = 'renew_contract';

    // Employee related
    case NewEmployee = 'new_employee';
    case EditEmployee = 'edit_employee';
    case NewBadge = 'new_badge';
    case RenewBadge = 'renew_badge';

    public function id(): ?int
    {
        return ModelsRequestType::where('name', $this->value)->value('id');
    }
}

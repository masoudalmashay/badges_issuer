<?php

namespace App\Services;

use App\Enums\Request\RequestStatus;
use App\Models\Request;
use Illuminate\Support\Facades\Auth;

class RequestService
{
    /**
     * Create a request for an entity.
     */
    public function createRequest(
        int $requestTypeId,
        string $targetType,
        int $targetId,
        ?array $data = null
    ): Request {
        return Request::create([
            'request_type_id' => $requestTypeId,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'data' => $data ? json_encode($data) : null,
            'status' => RequestStatus::Pending->value,
            'submitted_by' => Auth::id(),
            'reviewed_by' => null,
        ]);
    }
}

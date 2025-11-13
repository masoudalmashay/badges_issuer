<?php

namespace Database\Factories;

use App\Enums\Request\RequestStatus;
use App\Models\Company;
use App\Models\Request;
use App\Models\RequestType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RequestFactory extends Factory
{
    protected $model = Request::class;

    public function definition()
    {
        return [
            'request_type_id' => RequestType::factory(),
            'target_type' => Company::class,
            'target_id' => Company::factory(),
            'submitted_by' => User::factory(),
            'reviewed_by' => null,
            'data' => json_encode([]),
            'status' => RequestStatus::Pending->value,
            'reason' => null,
        ];
    }
}

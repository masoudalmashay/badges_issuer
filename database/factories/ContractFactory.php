<?php

namespace Database\Factories;

use App\Enums\Company\ContractStatus;
use App\Models\Company;
use App\Models\Contract;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContractFactory extends Factory
{
    protected $model = Contract::class;

    public function definition()
    {
        $start = Carbon::today();
        $end = $start->copy()->addYear();

        return [
            'company_id' => Company::factory(),
            'created_by' => User::factory(),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'status' => ContractStatus::Pending->value, // matches migration enum
        ];
    }
}

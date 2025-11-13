<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialItemPrice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'item_type',
        'action_type',
        'period_months',
        'price',
    ];
}

<?php

namespace App\Models;

use App\Enums\FinancialActionType;
use App\Enums\FinancialItemType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'entry_user_id',
        'approved_by',
        'target_type',
        'target_id',
        'item_type',
        'action_type',
        'duration_months',
        'price',
        'status',
        'entry_date',
        'approval_date',
        'refunded',
        'refund_date',
        'locked_at',
    ];

    protected $casts = [
        'item_type' => FinancialItemType::class,
        'action_type' => FinancialActionType::class,
        'refunded' => 'boolean',
        'entry_date' => 'date',
        'approval_date' => 'date',
        'refund_date' => 'date',
        'locked_at' => 'datetime',
    ];
}

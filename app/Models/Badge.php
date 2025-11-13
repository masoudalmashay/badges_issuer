<?php

namespace App\Models;

use App\Enums\Badge\BadgeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Badge extends Model
{
    use SoftDeletes;

    protected $table = 'badges';

    /**
     * Mass assignable attributes
     */
    protected $fillable = [
        'employee_id',
        'data_entry_point_id',
        'created_by',
        'badge_number',
        'qr_code',
        'employee_snapshot',
        'issue_date',
        'expiry_date',
        'status',
        'current_workplace',
    ];

    /**
     * Casts for attributes
     */
    protected $casts = [
        'employee_snapshot' => 'array',
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'status' => BadgeStatus::class,
    ];

    /**
     * Relations
     */

    // Badge belongs to an employee
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    // Badge belongs to the data entry point (where it was issued)
    public function dataEntryPoint(): BelongsTo
    {
        return $this->belongsTo(DataEntryPoint::class);
    }

    // Badge created by a user
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if badge is currently active
     */
    public function isActive(): bool
    {
        return $this->status === BadgeStatus::Active;
    }

    public function requests()
    {
        return $this->morphMany(Request::class, 'target');
    }
}

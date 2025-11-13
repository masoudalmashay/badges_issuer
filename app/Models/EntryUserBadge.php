<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntryUserBadge extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'work_locations',
        'job_title',
        'photo',
        'badge_number',
        'qr_code',
        'issue_date',
        'expiry_date',
        'created_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
    ];

    /**
     * The user who created this badge.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

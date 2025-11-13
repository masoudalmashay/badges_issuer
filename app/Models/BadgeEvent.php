<?php

namespace App\Models;

use App\Enums\Badge\BadgeEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BadgeEvent extends Model
{
    use SoftDeletes;

    protected $table = 'badge_events';

    /**
     * Mass assignable attributes
     */
    protected $fillable = [
        'badge_id',
        'created_by',
        'event_type',
        'reason',
    ];

    /**
     * Casts for attributes
     */
    protected $casts = [
        'event_type' => BadgeEventType::class,
    ];

    /**
     * Relations
     */

    // Event belongs to a badge
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    // Event created by a user
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check event type helper
     */
    public function isIssued(): bool
    {
        return $this->event_type === BadgeEventType::Issued;
    }

    public function isRenewed(): bool
    {
        return $this->event_type === BadgeEventType::Renewed;
    }

    public function isLost(): bool
    {
        return $this->event_type === BadgeEventType::Lost;
    }

    public function isExpired(): bool
    {
        return $this->event_type === BadgeEventType::Expired;
    }

    public function isRevoked(): bool
    {
        return $this->event_type === BadgeEventType::Revoked;
    }
}

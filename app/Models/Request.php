<?php

namespace App\Models;

use App\Enums\Request\RequestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Request extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'request_type_id',
        'target_type',
        'target_id',
        'data',
        'status',
        'submitted_by',
        'reviewed_by',
        'reason',
    ];

    protected $casts = [
        'data' => 'array',
        'status' => RequestStatus::class,
    ];

    public function target()
    {
        return $this->morphTo();
    }

    public function requestType()
    {
        return $this->belongsTo(RequestType::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

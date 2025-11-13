<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyTransfer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'from_point_id',
        'to_point_id',
        'reason',
        'moved_by',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function fromPoint()
    {
        return $this->belongsTo(DataEntryPoint::class, 'from_point_id');
    }

    public function toPoint()
    {
        return $this->belongsTo(DataEntryPoint::class, 'to_point_id');
    }

    public function mover()
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}

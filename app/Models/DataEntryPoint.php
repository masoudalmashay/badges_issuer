<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DataEntryPoint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'location_description',
        'point_code',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function companies()
    {
        return $this->hasMany(Company::class);
    }

    public function badges()
    {
        return $this->hasMany(Badge::class);
    }

    public function companyTransfersFrom()
    {
        return $this->hasMany(CompanyTransfer::class, 'from_point_id');
    }

    public function companyTransfersTo()
    {
        return $this->hasMany(CompanyTransfer::class, 'to_point_id');
    }

    // protected static function booted()
    // {
    //     static::deleting(function ($point) {
    //         if (!$point->isForceDeleting()) {
    //             $point->users()->delete();
    //         }
    //     });
    // }
}

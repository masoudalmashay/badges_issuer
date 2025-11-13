<?php

namespace App\Models;

use App\Enums\Company\CompanyPersonRole as ECompanyPersonRole;
use App\Enums\Company\CompanyPersonRoleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyPersonRole extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_person_id',
        'role',
        'status',
    ];

    protected $casts = [
        'role' => ECompanyPersonRole::class,
        'status' => CompanyPersonRoleStatus::class,
    ];

    public function person()
    {
        return $this->belongsTo(CompanyPerson::class, 'company_person_id');
    }
}

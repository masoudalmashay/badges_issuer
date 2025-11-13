<?php

namespace App\Models;

use App\Enums\Company\CompanyPersonStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyPerson extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'company_people';

    protected $fillable = [
        'created_by',
        'company_id',
        'name',
        'birth_date',
        'birth_place',
        'nationality_id',
        'national_id',
        'passport_number',
        'marital_status',
        'current_workplace',
        'start_date',
        'previous_workplace',
        'education',
        'graduation_date',
        'graduation_place',
        'residence_address',
        'phone',
        'email',
        'roles',
        'status',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'start_date' => 'date',
        'graduation_date' => 'date',
        'status' => CompanyPersonStatus::class,
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function nationality()
    {
        return $this->belongsTo(Nationality::class);
    }

    public function requests()
    {
        return $this->morphMany(Request::class, 'target');
    }

    public function roles()
    {
        return $this->hasMany(CompanyPersonRole::class, 'company_person_id');
    }

    public function scopeManagers($query)
    {
        return $query->where('role', 'manager');
    }

    public function scopeAgents($query)
    {
        return $query->where('role', 'agent');
    }
}

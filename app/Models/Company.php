<?php

namespace App\Models;

use App\Enums\Company\CompanyStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'registration_number',
        'name_en',
        'name_ar',
        'nationality_id',
        'branches',
        'projects',
        'address',
        'created_by',
        'approved_by',
        'status',
        'price',
        'data_entry_point_id',
        'previous_data_entry_point_id',
        'force_inactive',
    ];

    protected $casts = [
        'status' => CompanyStatus::class,
        'price' => 'float',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function people()
    {
        return $this->hasMany(CompanyPerson::class);
    }

    public function activeManager()
    {
        return $this->people()->managers()->where('status', 'active')->first();
    }

    public function activeAgent()
    {
        return $this->people()->agents()->where('status', 'active')->first();
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function requests()
    {
        return $this->morphMany(Request::class, 'target');
    }

    public function nationality()
    {
        return $this->belongsTo(Nationality::class);
    }

    public function dataEntryPoint()
    {
        return $this->belongsTo(DataEntryPoint::class, 'data_entry_point_id');
    }
}

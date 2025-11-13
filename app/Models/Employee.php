<?php

namespace App\Models;

use App\Enums\EducationLevel;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\MaritalStatus;
use App\Enums\Religion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $table = 'employees';

    /**
     * Mass assignable attributes
     */
    protected $fillable = [
        'company_id',
        'created_by',
        'name',
        'birth_date',
        'birth_place',
        'nationality_id',
        'marital_status',
        'religion',
        'job_title',
        'education_level',
        'passport_number',
        'passport_issue_date',
        'passport_expiry_date',
        'passport_issue_place',
        'foreign_address',
        'foreign_phone',
        'local_address',
        'local_phone',
        'entry_date',
        'visa_number',
        'visa_type',
        'visa_issue_place',
        'visa_expiry_date',
        'photo',
        'status',
    ];

    /**
     * Attribute casting
     */
    protected $casts = [
        'birth_date' => 'date',
        'passport_issue_date' => 'date',
        'passport_expiry_date' => 'date',
        'entry_date' => 'date',
        'visa_expiry_date' => 'date',
        'marital_status' => MaritalStatus::class,
        'religion' => Religion::class,
        'education_level' => EducationLevel::class,
        'status' => EmployeeStatus::class,
    ];

    /**
     * Relationships
     */

    // Employee belongs to a company
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // Employee belongs to a nationality
    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Nationality::class);
    }

    // Employee created by a user
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Employee has many badges
    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class);
    }

    public function requests()
    {
        return $this->morphMany(Request::class, 'target');
    }
}

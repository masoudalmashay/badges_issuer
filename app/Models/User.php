<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'data_entry_point_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the data entry point.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<DataEntryPoint, User>
     */
    public function dataEntryPoint()
    {
        return $this->belongsTo(DataEntryPoint::class, 'data_entry_point_id');
    }

    public function companies()
    {
        return $this->hasMany(Company::class, 'created_by');
    }

    public function requests()
    {
        return $this->hasMany(Request::class, 'submitted_by');
    }

    public function createdPeople()
    {
        return $this->hasMany(CompanyPerson::class, 'created_by');
    }

    public function createdContracts()
    {
        return $this->hasMany(Contract::class, 'created_by');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin->value);
    }
}

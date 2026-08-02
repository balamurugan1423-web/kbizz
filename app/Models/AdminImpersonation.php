<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminImpersonation extends Model
{
    use HasFactory;

    protected $fillable = [
        'super_admin_id',
        'company_id',
        'impersonated_user_id',
        'token',
        'expires_at',
        'exited_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'exited_at'  => 'datetime',
    ];

    /**
     * Get the Super Admin who initiated the impersonation.
     */
    public function superAdmin()
    {
        return $this->belongsTo(User::class, 'super_admin_id');
    }

    /**
     * Get the company being impersonated.
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the impersonated user (company admin).
     */
    public function impersonatedUser()
    {
        return $this->belongsTo(User::class, 'impersonated_user_id');
    }
}

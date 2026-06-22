<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;      // ← important

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'company_id', 'name', 'email', 'password',
        'role', 'phone', 'status',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class);
    }

    // Helper: Check if user has permission
    public function hasPermission(string $permission): bool
    {
        // Super admin has full access
        if ($this->role === 'super_admin') {
            return true;
        }

        // Admin has full access to company resources
        if ($this->role === 'admin') {
            return true;
        }

        // Staff check explicit permissions
        return $this->permissions()->where('name', $permission)->exists();
    }
}
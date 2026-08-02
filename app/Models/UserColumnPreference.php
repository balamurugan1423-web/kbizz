<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class UserColumnPreference extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'company_id',
        'user_id',
        'module',
        'columns_json',
    ];

    protected $casts = [
        'columns_json' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

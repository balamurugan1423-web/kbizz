<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\LogsActivity;

class ChitGroup extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'company_id',
        'name',
        'total_amount',
        'monthly_amount',
        'members_count',
        'duration_months',
        'start_date',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
    ];

    public function members()
    {
        return $this->hasMany(ChitMember::class);
    }

    public function auctions()
    {
        return $this->hasMany(ChitAuction::class);
    }
}

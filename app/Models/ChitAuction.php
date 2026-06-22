<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class ChitAuction extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'company_id',
        'chit_group_id',
        'month_no',
        'won_by_member_id',
        'bid_amount',
        'dividend_per_member',
        'prize_amount_paid',
        'payment_date',
        'payment_method',
        'payment_reference',
        'status',
    ];

    protected $casts = [
        'payment_date' => 'date',
    ];

    public function chitGroup()
    {
        return $this->belongsTo(ChitGroup::class);
    }

    public function winner()
    {
        return $this->belongsTo(ChitMember::class, 'won_by_member_id');
    }
}

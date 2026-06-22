<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChitCollection extends Model
{
    use HasFactory;

    protected $fillable = [
        'chit_group_id',
        'chit_member_id',
        'month_no',
        'amount',
        'paid_date',
        'payment_method',
        'status',
        'late_fee',
    ];

    public function member()
    {
        return $this->belongsTo(ChitMember::class, 'chit_member_id');
    }
}

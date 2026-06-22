<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChitMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'chit_group_id',
        'customer_id',
        'ticket_no',
        'joined_date',
        'status',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function chitGroup()
    {
        return $this->belongsTo(ChitGroup::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class SubscriptionPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'company_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'amount',
        'plan',
        'status',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}

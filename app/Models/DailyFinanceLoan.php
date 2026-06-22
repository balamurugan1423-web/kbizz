<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\LogsActivity;

class DailyFinanceLoan extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'company_id',
        'customer_id',
        'loan_no',
        'loan_date',
        'principal_amount',
        'interest_rate_percent',
        'interest_amount',
        'gst_rate',
        'gst_amount',
        'total_collectable',
        'status',
        'disbursed_at',
        'collected_at',
    ];

    protected $casts = [
        'loan_date'             => 'date',
        'principal_amount'      => 'float',
        'interest_rate_percent' => 'float',
        'interest_amount'       => 'float',
        'gst_rate'              => 'float',
        'gst_amount'            => 'float',
        'total_collectable'     => 'float',
        'disbursed_at'          => 'datetime',
        'collected_at'          => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}

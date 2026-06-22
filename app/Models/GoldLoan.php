<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\LogsActivity;

class GoldLoan extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'company_id',
        'customer_id',
        'loan_no',
        'gold_type',
        'gold_weight',
        'gold_purity',
        'gold_rate_per_gram',
        'gold_value',
        'loan_amount',
        'interest_rate_monthly',
        'pledge_date',
        'due_date',
        'status',
        'auction_date',
        'auction_amount',
        'auction_notes',
    ];

    protected $casts = [
        'pledge_date'  => 'date',
        'due_date'     => 'date',
        'auction_date' => 'date',
    ];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function items()    { return $this->hasMany(GoldItem::class, 'loan_id'); }
    public function payments() { return $this->hasMany(GoldLoanPayment::class, 'loan_id'); }

    // Calculate interest for N months
    public function calculateInterest(int $months): float
    {
        return round(
            $this->loan_amount * ($this->interest_rate_monthly / 100) * $months,
            2
        );
    }
}
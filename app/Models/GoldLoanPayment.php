<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoldLoanPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'company_id',
        'payment_date',
        'principal_amount',
        'interest_amount',
        'total_amount',
        'payment_method',
        'receipt_no',
    ];

    public function loan()
    {
        return $this->belongsTo(GoldLoan::class, 'loan_id');
    }
}

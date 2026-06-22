<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\LogsActivity;

class Customer extends Model
{
    use HasFactory, BelongsToTenant, LogsActivity;

    protected $fillable = [
        'company_id',
        'name',
        'phone',
        'email',
        'address',
        'aadhaar',
        'photo',
        'daily_finance_interest_rate',
    ];

    public function dailyFinanceLoans()
    {
        return $this->hasMany(DailyFinanceLoan::class);
    }
}

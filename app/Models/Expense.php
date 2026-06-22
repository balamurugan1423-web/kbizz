<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\LogsActivity;

class Expense extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'company_id',
        'category',
        'amount',
        'date',
        'description',
        'receipt_photo',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'float',
    ];
}

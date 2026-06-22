<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class StockMovement extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'company_id',
        'product_id',
        'type',
        'quantity',
        'reference',
        'date',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

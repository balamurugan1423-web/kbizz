<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\LogsActivity;

class Product extends Model
{
    use HasFactory, BelongsToTenant, LogsActivity;

    protected $fillable = [
        'company_id',
        'name',
        'category',
        'unit',
        'purchase_price',
        'sale_price',
        'gst_rate',
        'stock_quantity',
        'min_stock',
        'barcode',
    ];

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}

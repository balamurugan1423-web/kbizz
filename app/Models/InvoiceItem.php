<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    // Line items do not need created_at / updated_at columns
    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'product_id',
        'description',
        'quantity',
        'unit_price',
        'gst_rate',
        'gst_amount',
        'total',
    ];

    /**
     * Get the parent invoice.
     */
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Get the associated product (if selected from catalog).
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

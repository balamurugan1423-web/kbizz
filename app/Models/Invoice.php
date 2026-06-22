<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\LogsActivity;

class Invoice extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'company_id',
        'customer_id',
        'invoice_no',
        'date',
        'due_date',
        'subtotal',
        'gst_amount',
        'discount',
        'total',
        'paid_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'date'     => 'date',
        'due_date' => 'date',
    ];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function items()    { return $this->hasMany(InvoiceItem::class); }
    public function payments() { return $this->hasMany(Payment::class); }

    // Calculated: how much is still owed
    public function getDueAmountAttribute(): float
    {
        return $this->total - $this->paid_amount;
    }
}
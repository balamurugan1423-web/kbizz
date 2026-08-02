<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class InvoiceTemplate extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'company_id',
        'name',
        'module',
        'is_default',
        'size',
        'orientation',
        'sections',
        'primary_color',
        'font_family',
    ];

    protected $casts = [
        'sections'   => 'array',
        'is_default' => 'boolean',
    ];

    /**
     * Boot helper to unset other default templates of the same module on save.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->is_default) {
                // Set other templates of this module for this company to NOT default
                static::where('company_id', $model->company_id)
                    ->where('module', $model->module)
                    ->where('id', '!=', $model->id)
                    ->update(['is_default' => false]);
            }
        });
    }

    /**
     * Get default sections config.
     */
    public static function getDefaultSections(): array
    {
        return [
            'top_header' => [
                'enabled' => true,
                'style' => 1,
                'show_logo' => true,
                'show_company_name' => true,
                'show_address' => true,
                'show_phone' => true,
                'show_email' => true,
                'show_gstin' => true,
                'show_pan' => true,
                'show_state' => true
            ],
            'header' => [
                'enabled' => true,
                'style' => 1,
                'show_customer_bill_to' => true,
                'show_customer_ship_to' => false,
                'show_invoice_no' => true,
                'show_invoice_date' => true,
                'show_due_date' => true,
                'show_sales_person' => false,
                'show_po_number' => false,
                'show_vehicle_number' => false,
                'show_reference_no' => false
            ],
            'einvoice' => [
                'enabled' => false
            ],
            'item_table' => [
                'enabled' => true,
                'style' => 1,
                'font_size' => 'medium',
                'show_sno' => true,
                'show_hsn' => true,
                'show_qty' => true,
                'show_unit' => true,
                'show_rate' => true,
                'show_discount' => true,
                'show_gst_percent' => true,
                'show_amount' => true
            ],
            'total_summary' => [
                'enabled' => true,
                'style' => 1,
                'show_subtotal' => true,
                'show_discount' => true,
                'show_tax' => true,
                'show_round_off' => true,
                'show_additional_charges' => false,
                'amount_in_words' => 'english'
            ],
            'hsn_summary' => [
                'enabled' => true,
                'style' => 1
            ],
            'bank_details' => [
                'enabled' => true,
                'style' => 1
            ],
            'payment_details' => [
                'enabled' => true
            ],
            'remarks' => [
                'enabled' => true,
                'show_notes' => true,
                'show_terms' => true,
                'custom_terms' => "1. Interest at the rate of 18% per annum will be charged if payment is not made within the due date.\n2. All disputes are subject to local jurisdiction.\n3. Goods once sold or pledged cannot be returned or exchanged without authorized clearance."
            ],
            'signature' => [
                'enabled' => true,
                'style' => 1
            ]
        ];
    }
}

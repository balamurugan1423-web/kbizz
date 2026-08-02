<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    /**
     * Constructor setting up RBAC policies.
     */
    public function __construct()
    {
        $this->middleware('permission:invoices.read')->only(['index', 'show']);
        $this->middleware('permission:invoices.create')->only(['store']);
        $this->middleware('permission:invoices.update')->only(['update']);
        $this->middleware('permission:invoices.delete')->only(['destroy']);
    }

    /**
     * Display a listing of the tenant's invoices.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::query()->with('customer');

        // Search query (invoice number or customer name)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($sub) use ($search) {
                      $sub->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        $invoices = $query->latest('date')->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'data'    => $invoices,
        ]);
    }

    /**
     * Store a newly created invoice in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'customer_id'      => [
                'required',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'invoice_no'       => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('invoices')->where('company_id', $companyId),
            ],
            'date'             => 'required|date',
            'due_date'         => 'nullable|date|after_or_equal:date',
            'discount'         => 'nullable|numeric|min:0',
            'status'           => 'required|in:draft,sent,paid,cancelled',
            'notes'            => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.product_id' => [
                'nullable',
                Rule::exists('products', 'id')->where('company_id', $companyId),
            ],
            'items.*.description'=> 'required|string|max:255',
            'items.*.quantity'   => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.gst_rate'   => 'required|numeric|in:0,5,12,18,28',
        ]);

        DB::beginTransaction();
        try {
            // 1. Auto-sequence invoice number if left empty
            $invoiceNo = $request->input('invoice_no');
            if (empty($invoiceNo)) {
                $invoiceNo = $this->generateInvoiceNumber($companyId, $request->input('date'));
            }

            // 2. Loop items to calculate totals
            $subtotal = 0;
            $gstAmountSum = 0;
            $itemsData = [];

            foreach ($request->input('items') as $item) {
                $qty = (float)$item['quantity'];
                $price = (float)$item['unit_price'];
                $gstRate = (float)$item['gst_rate'];

                $lineSubtotal = $qty * $price;
                $lineGst = $lineSubtotal * $gstRate / 100;
                $lineTotal = $lineSubtotal + $lineGst;

                $subtotal += $lineSubtotal;
                $gstAmountSum += $lineGst;

                $itemsData[] = [
                    'product_id'  => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity'    => $qty,
                    'unit_price'  => $price,
                    'gst_rate'    => $gstRate,
                    'gst_amount'  => $lineGst,
                    'total'       => $lineTotal,
                ];
            }

            $discount = (float)$request->input('discount', 0);
            $total = max(0, $subtotal + $gstAmountSum - $discount);
            $status = $request->input('status');

            // 3. Create invoice record
            $invoice = Invoice::create([
                'company_id'  => $companyId,
                'customer_id' => $request->customer_id,
                'invoice_no'  => $invoiceNo,
                'date'        => $request->date,
                'due_date'    => $request->due_date,
                'subtotal'    => $subtotal,
                'gst_amount'  => $gstAmountSum,
                'discount'    => $discount,
                'total'       => $total,
                'paid_amount' => $status === 'paid' ? $total : 0,
                'status'      => $status,
                'notes'       => $request->notes,
            ]);

            // 4. Create child items and apply inventory integration if non-draft status
            $deductStock = ($status === 'sent' || $status === 'paid');

            foreach ($itemsData as $item) {
                $invoiceItem = $invoice->items()->create($item);

                if ($deductStock && $item['product_id']) {
                    $product = Product::where('id', $item['product_id'])->lockForUpdate()->first();
                    if ($product) {
                        $product->decrement('stock_quantity', $item['quantity']);
                        
                        // Log outflow movement
                        StockMovement::create([
                            'company_id' => $companyId,
                            'product_id' => $product->id,
                            'type'       => 'out',
                            'quantity'   => $item['quantity'],
                            'reference'  => $invoiceNo,
                            'date'       => $request->date,
                            'notes'      => "Inventory billing depletion from Invoice {$invoiceNo}.",
                        ]);
                    }
                }
            }

            DB::commit();

            // Trigger SMS if customer has phone and status is not draft
            if ($invoice->status !== 'draft') {
                $invoice->load('customer');
                if ($invoice->customer && $invoice->customer->phone) {
                    try {
                        $smsService = resolve(\App\Services\SmsService::class);
                        $company = $request->user()->company;
                        $lang = request()->header('X-App-Locale', request()->header('Accept-Language', 'en'));

                        if (str_contains($lang, 'ta')) {
                            $msg = "அன்புள்ள {$invoice->customer->name}, உங்களுக்கான பில் {$invoice->invoice_no} உருவாக்கப்பட்டுள்ளது. மொத்த தொகை: ரூ. " . number_format($invoice->total, 2) . ". நன்றி! - {$company->name}";
                        } else {
                            $msg = "Dear {$invoice->customer->name}, your Invoice {$invoice->invoice_no} has been generated. Total Amount: Rs. " . number_format($invoice->total, 2) . ". Thank you! - {$company->name}";
                        }

                        $smsService->sendSms($invoice->customer->phone, $msg, $company);
                    } catch (\Exception $smsEx) {
                        \Illuminate\Support\Facades\Log::warning('Auto SMS failed for Invoice: ' . $smsEx->getMessage());
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Invoice created successfully.',
                'data'    => $invoice->load('items'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create invoice.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display the specified invoice with lines and customer data.
     */
    public function show(int $id): JsonResponse
    {
        $invoice = Invoice::with(['customer', 'items.product', 'payments'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $invoice,
        ]);
    }

    /**
     * Update the specified invoice in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $invoice = Invoice::with('items')->findOrFail($id);
        $companyId = $request->user()->company_id;

        $request->validate([
            'customer_id'      => [
                'required',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'invoice_no'       => [
                'required',
                'string',
                'max:50',
                Rule::unique('invoices')->where('company_id', $companyId)->ignore($invoice->id),
            ],
            'date'             => 'required|date',
            'due_date'         => 'nullable|date|after_or_equal:date',
            'discount'         => 'nullable|numeric|min:0',
            'status'           => 'required|in:draft,sent,paid,cancelled',
            'notes'            => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.product_id' => [
                'nullable',
                Rule::exists('products', 'id')->where('company_id', $companyId),
            ],
            'items.*.description'=> 'required|string|max:255',
            'items.*.quantity'   => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.gst_rate'   => 'required|numeric|in:0,5,12,18,28',
        ]);

        DB::beginTransaction();
        try {
            // 1. Revert previous stock deductions if invoice was already active
            $oldStatus = $invoice->status;
            if ($oldStatus === 'sent' || $oldStatus === 'paid') {
                $this->revertStockDeductions($invoice);
            }

            // 2. Loop new items to calculate totals
            $subtotal = 0;
            $gstAmountSum = 0;
            $itemsData = [];

            foreach ($request->input('items') as $item) {
                $qty = (float)$item['quantity'];
                $price = (float)$item['unit_price'];
                $gstRate = (float)$item['gst_rate'];

                $lineSubtotal = $qty * $price;
                $lineGst = $lineSubtotal * $gstRate / 100;
                $lineTotal = $lineSubtotal + $lineGst;

                $subtotal += $lineSubtotal;
                $gstAmountSum += $lineGst;

                $itemsData[] = [
                    'product_id'  => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity'    => $qty,
                    'unit_price'  => $price,
                    'gst_rate'    => $gstRate,
                    'gst_amount'  => $lineGst,
                    'total'       => $lineTotal,
                ];
            }

            $discount = (float)$request->input('discount', 0);
            $total = max(0, $subtotal + $gstAmountSum - $discount);
            $status = $request->input('status');
            $invoiceNo = $request->input('invoice_no');

            // 3. Update main invoice record
            $invoice->update([
                'customer_id' => $request->customer_id,
                'invoice_no'  => $invoiceNo,
                'date'        => $request->date,
                'due_date'    => $request->due_date,
                'subtotal'    => $subtotal,
                'gst_amount'  => $gstAmountSum,
                'discount'    => $discount,
                'total'       => $total,
                'paid_amount' => $status === 'paid' ? $total : 0,
                'status'      => $status,
                'notes'       => $request->notes,
            ]);

            // 4. Delete old line items
            $invoice->items()->delete();

            // 5. Create new line items and apply new stock decrements if status is active
            $deductStock = ($status === 'sent' || $status === 'paid');

            foreach ($itemsData as $item) {
                $invoice->items()->create($item);

                if ($deductStock && $item['product_id']) {
                    $product = Product::where('id', $item['product_id'])->lockForUpdate()->first();
                    if ($product) {
                        $product->decrement('stock_quantity', $item['quantity']);
                        
                        // Log outflow movement
                        StockMovement::create([
                            'company_id' => $companyId,
                            'product_id' => $product->id,
                            'type'       => 'out',
                            'quantity'   => $item['quantity'],
                            'reference'  => $invoiceNo,
                            'date'       => $request->date,
                            'notes'      => "Inventory billing depletion from Invoice {$invoiceNo} (Updated).",
                        ]);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Invoice details updated successfully.',
                'data'    => $invoice->load('items'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update invoice details.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Remove the specified invoice from storage, restoring inventory.
     */
    public function destroy(int $id): JsonResponse
    {
        $invoice = Invoice::with('items')->findOrFail($id);

        DB::beginTransaction();
        try {
            // Restore inventory stock if they had been deducted
            if ($invoice->status === 'sent' || $invoice->status === 'paid') {
                $this->revertStockDeductions($invoice);
            }

            $invoice->delete(); // Cascades delete to invoice_items

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Invoice deleted successfully.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete invoice.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    // --------------------------------------------------
    // Private Helper Actions
    // --------------------------------------------------

    /**
     * Auto-sequence next invoice number: INV-YYYY-XXXX.
     */
    private function generateInvoiceNumber(int $companyId, string $date): string
    {
        $year = date('Y', strtotime($date));
        $prefix = "INV-{$year}-";

        // Query max sequence for this company and year prefix
        $maxInvoiceNo = Invoice::where('company_id', $companyId)
                               ->where('invoice_no', 'like', "{$prefix}%")
                               ->max('invoice_no');

        if ($maxInvoiceNo) {
            // Extract suffix sequence number
            $sequence = (int) substr($maxInvoiceNo, strlen($prefix));
            $nextSequence = $sequence + 1;
        } else {
            $nextSequence = 1;
        }

        return $prefix . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Revert stock deductions for an invoice and clean up audit trails.
     */
    private function revertStockDeductions(Invoice $invoice): void
    {
        foreach ($invoice->items as $item) {
            if ($item->product_id) {
                // Restore stock level
                $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $product->increment('stock_quantity', $item->quantity);
                }
            }
        }

        // Delete associated stock movements matching this invoice number
        StockMovement::where('company_id', $invoice->company_id)
                     ->where('reference', $invoice->invoice_no)
                     ->delete();
    }

    /**
     * Download Invoice PDF using customizable templates.
     */
    public function downloadPdf(int $id)
    {
        $invoice = Invoice::with(['customer', 'items.product'])->findOrFail($id);
        $company = request()->user()->company;

        // Fetch company's default invoice template for sales_invoice
        $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
            ->where('module', 'sales_invoice')
            ->where('is_default', true)
            ->first();

        if (!$template) {
            $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
                ->where('module', 'sales_invoice')
                ->first();
        }

        if (!$template) {
            $template = new \App\Models\InvoiceTemplate([
                'name' => 'Standard Default',
                'module' => 'sales_invoice',
                'size' => 'A4',
                'orientation' => 'portrait',
                'primary_color' => '#6366f1',
                'font_family' => 'default',
                'sections' => \App\Models\InvoiceTemplate::getDefaultSections(),
            ]);
        }

        $paperSize = 'a4';
        if ($template->size === 'A5') {
            $paperSize = 'a5';
        } elseif ($template->size === 'thermal_58') {
            $paperSize = [0, 0, 164, 450];
        } elseif ($template->size === 'thermal_80') {
            $paperSize = [0, 0, 227, 600];
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice.master', [
            'template' => $template,
            'sections' => $template->sections,
            'company'  => $company,
            'data'     => $invoice,
            'module'   => 'sales_invoice',
        ]);

        $pdf->setPaper($paperSize, $template->orientation);

        return $pdf->download("Invoice_{$invoice->invoice_no}.pdf");
    }
}

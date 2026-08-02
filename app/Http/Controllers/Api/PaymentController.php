<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /**
     * Constructor setting up RBAC policies.
     */
    public function __construct()
    {
        $this->middleware('permission:payments.read')->only(['index', 'show']);
        $this->middleware('permission:payments.create')->only(['store']);
        $this->middleware('permission:payments.update')->only(['update']);
        $this->middleware('permission:payments.delete')->only(['destroy']);
    }

    /**
     * Display a listing of payment receipts.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::query()->with('invoice.customer');

        // Search by payment reference_no, invoice number, or customer name
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhereHas('invoice', function ($sub) use ($search) {
                      $sub->where('invoice_no', 'like', "%{$search}%")
                          ->orWhereHas('customer', function ($cQuery) use ($search) {
                              $cQuery->where('name', 'like', "%{$search}%");
                          });
                  });
            });
        }

        // Filter by payment method
        if ($request->filled('method')) {
            $query->where('method', $request->input('method'));
        }

        // Filter by invoice_id
        if ($request->filled('invoice_id')) {
            $query->where('invoice_id', $request->input('invoice_id'));
        }

        $payments = $query->latest('payment_date')->latest('id')->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'data'    => $payments,
        ]);
    }

    /**
     * Record a new invoice payment.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'invoice_id'   => [
                'required',
                Rule::exists('invoices', 'id')->where('company_id', $companyId),
            ],
            'amount'       => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'method'       => 'required|in:cash,upi,card,bank,cheque',
            'reference_no' => 'nullable|string|max:100',
            'notes'        => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $invoice = Invoice::where('id', $request->invoice_id)->lockForUpdate()->first();

            if (in_array($invoice->status, ['draft', 'cancelled'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payments cannot be recorded against draft or cancelled invoices.',
                ], 422);
            }

            $amount = (float) $request->amount;
            $dueAmount = (float) $invoice->due_amount;

            // Enforce that payment does not exceed outstanding due balance
            if (round($amount, 2) > round($dueAmount, 2)) {
                return response()->json([
                    'success' => false,
                    'message' => "Payment amount (₹" . number_format($amount, 2) . ") exceeds the outstanding balance (₹" . number_format($dueAmount, 2) . ").",
                ], 422);
            }

            // Create Payment record
            $payment = Payment::create([
                'company_id'   => $companyId,
                'invoice_id'   => $request->invoice_id,
                'amount'       => $amount,
                'payment_date' => $request->payment_date,
                'method'       => $request->method,
                'reference_no' => $request->reference_no,
                'notes'        => $request->notes,
            ]);

            // Update Invoice paid_amount
            $invoice->increment('paid_amount', $amount);

            // Update status if fully paid
            $invoice->refresh();
            if (round($invoice->paid_amount, 2) >= round($invoice->total, 2)) {
                $invoice->update(['status' => 'paid']);
            }

            DB::commit();

            // Trigger SMS if customer has phone
            $invoice->load('customer');
            if ($invoice->customer && $invoice->customer->phone) {
                try {
                    $smsService = resolve(\App\Services\SmsService::class);
                    $company = $request->user()->company;
                    $lang = request()->header('X-App-Locale', request()->header('Accept-Language', 'en'));

                    if (str_contains($lang, 'ta')) {
                        $msg = "அன்புள்ள {$invoice->customer->name}, உங்களுடைய பில் {$invoice->invoice_no} க்கான செலுத்துதல் ரூ. " . number_format($amount, 2) . " வெற்றிகரமாக பெறப்பட்டது. மீதமுள்ள தொகை: ரூ. " . number_format($invoice->due_amount, 2) . ". நன்றி! - {$company->name}";
                    } else {
                        $msg = "Dear {$invoice->customer->name}, your payment of Rs. " . number_format($amount, 2) . " for Invoice {$invoice->invoice_no} has been received. Remaining Balance: Rs. " . number_format($invoice->due_amount, 2) . ". Thank you! - {$company->name}";
                    }

                    $smsService->sendSms($invoice->customer->phone, $msg, $company);
                } catch (\Exception $smsEx) {
                    \Illuminate\Support\Facades\Log::warning('Auto SMS failed for Payment: ' . $smsEx->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded successfully.',
                'data'    => $payment->load('invoice.customer'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to record payment.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display a specific payment.
     */
    public function show(int $id): JsonResponse
    {
        $payment = Payment::with('invoice.customer')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $payment,
        ]);
    }

    /**
     * Update an existing payment record.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $payment = Payment::findOrFail($id);
        $companyId = $request->user()->company_id;

        $request->validate([
            'amount'       => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'method'       => 'required|in:cash,upi,card,bank,cheque',
            'reference_no' => 'nullable|string|max:100',
            'notes'        => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $invoice = Invoice::where('id', $payment->invoice_id)->lockForUpdate()->first();

            $oldAmount = (float) $payment->amount;
            $newAmount = (float) $request->amount;

            // Recalculate remaining due balance by temporarily reverting old payment
            $currentPaidAmount = (float) $invoice->paid_amount;
            $revertedPaidAmount = max(0, $currentPaidAmount - $oldAmount);
            $revertedDueAmount = $invoice->total - $revertedPaidAmount;

            if (round($newAmount, 2) > round($revertedDueAmount, 2)) {
                return response()->json([
                    'success' => false,
                    'message' => "Updated payment amount (₹" . number_format($newAmount, 2) . ") exceeds the recalculated outstanding balance (₹" . number_format($revertedDueAmount, 2) . ").",
                ], 422);
            }

            // Update Payment record
            $payment->update([
                'amount'       => $newAmount,
                'payment_date' => $request->payment_date,
                'method'       => $request->method,
                'reference_no' => $request->reference_no,
                'notes'        => $request->notes,
            ]);

            // Update Invoice paid_amount
            $diff = $newAmount - $oldAmount;
            if ($diff > 0) {
                $invoice->increment('paid_amount', $diff);
            } elseif ($diff < 0) {
                $invoice->decrement('paid_amount', abs($diff));
            }

            $invoice->refresh();

            // Adjust invoice status based on new paid amount
            if (round($invoice->paid_amount, 2) >= round($invoice->total, 2)) {
                $invoice->update(['status' => 'paid']);
            } else {
                // If it was paid, but is now underpaid, revert to sent or overdue
                if ($invoice->status === 'paid') {
                    $dueDate = $invoice->due_date;
                    $status = ($dueDate && now()->greaterThan($dueDate)) ? 'overdue' : 'sent';
                    $invoice->update(['status' => $status]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment details updated successfully.',
                'data'    => $payment->load('invoice.customer'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update payment.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Delete (void) a payment record.
     */
    public function destroy(int $id): JsonResponse
    {
        $payment = Payment::findOrFail($id);

        DB::beginTransaction();
        try {
            $invoice = Invoice::where('id', $payment->invoice_id)->lockForUpdate()->first();

            // Decrement paid_amount on invoice
            $invoice->decrement('paid_amount', $payment->amount);

            $invoice->refresh();

            // Revert status to sent or overdue if it was paid
            if ($invoice->status === 'paid') {
                $dueDate = $invoice->due_date;
                $status = ($dueDate && now()->greaterThan($dueDate)) ? 'overdue' : 'sent';
                $invoice->update(['status' => $status]);
            }

            // Delete the payment record
            $payment->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment voided and deleted successfully.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to void payment.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Download Payment Receipt PDF using customizable templates.
     */
    public function downloadPdf(int $id)
    {
        $payment = Payment::with(['invoice.customer'])->findOrFail($id);
        $company = request()->user()->company;

        // Fetch company's default invoice template for receipt module
        $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
            ->where('module', 'receipt')
            ->where('is_default', true)
            ->first();

        if (!$template) {
            $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
                ->where('module', 'receipt')
                ->first();
        }

        if (!$template) {
            $template = new \App\Models\InvoiceTemplate([
                'name' => 'Standard Default',
                'module' => 'receipt',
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

        // Map Payment fields to match common invoice view parameters
        $receiptData = new \stdClass();
        $receiptData->customer = $payment->invoice->customer ?? new \stdClass();
        $receiptData->receipt_no = "REC-{$payment->id}";
        $receiptData->date = $payment->payment_date;
        $receiptData->payment_mode = ucfirst($payment->method);
        $receiptData->amount = $payment->amount;
        $receiptData->reference_no = $payment->reference_no ?? 'N/A';
        $receiptData->notes = $payment->notes;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice.master', [
            'template' => $template,
            'sections' => $template->sections,
            'company'  => $company,
            'data'     => $receiptData,
            'module'   => 'receipt',
        ]);

        $pdf->setPaper($paperSize, $template->orientation);

        return $pdf->download("Receipt_{$receiptData->receipt_no}.pdf");
    }
}

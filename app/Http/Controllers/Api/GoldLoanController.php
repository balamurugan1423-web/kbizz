<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GoldLoan;
use App\Models\GoldLoanPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GoldLoanController extends Controller
{
    /**
     * Constructor setting up RBAC policies and premium plan tier protection.
     */
    public function __construct()
    {
        $this->middleware('permission:gold_loans.read')->only(['index', 'show']);
        $this->middleware('permission:gold_loans.create')->only(['store']);
        $this->middleware('permission:gold_loans.update')->only(['update', 'addPayment', 'auction']);
        $this->middleware('permission:gold_loans.delete')->only(['destroy']);

        // Protect routes against non-premium subscription tiers
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if ($user && $user->role !== 'super_admin' && $user->company) {
                if ($user->company->plan !== 'premium') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Gold Loan management is restricted to premium plan subscriptions.'
                    ], 403);
                }
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of gold loans.
     */
    public function index(Request $request): JsonResponse
    {
        $query = GoldLoan::with('customer');

        // Search loan number or customer name
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('loan_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($c) use ($search) {
                      $c->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Date range
        if ($request->filled('start_date')) {
            $query->where('pledge_date', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->where('pledge_date', '<=', $request->input('end_date'));
        }

        $loans = $query->latest('pledge_date')->latest('id')->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'data'    => $loans
        ]);
    }

    /**
     * Store a newly created gold loan.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $request->validate([
            'customer_id'           => 'required|exists:customers,id',
            'gold_type'             => 'required|in:jewel,coin,bar',
            'gold_weight'           => 'required|numeric|min:0.1',
            'gold_purity'           => 'required|in:24K,22K,18K,16K',
            'gold_rate_per_gram'    => 'required|numeric|min:1',
            'loan_amount'           => 'required|numeric|min:1',
            'interest_rate_monthly' => 'required|numeric|min:0',
            'pledge_date'           => 'required|date',
            'due_date'              => 'required|date|after_or_equal:pledge_date',
            'items'                 => 'required|array|min:1',
            'items.*.item_name'     => 'required|string|max:100',
            'items.*.weight'        => 'required|numeric|min:0.1',
            'items.*.purity'        => 'required|in:24K,22K,18K,16K',
            'items.*.description'   => 'nullable|string|max:255',
        ]);

        // Appraised valuation check
        $goldValue = round($request->gold_weight * $request->gold_rate_per_gram, 2);
        
        // 85% LTV safety threshold
        if ($request->loan_amount > $goldValue * 0.85) {
            return response()->json([
                'success' => false,
                'message' => 'Requested loan amount exceeds the maximum allowed 85% LTV appraised value.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Generate sequential unique loan number GL-YYYY-0001
            $year = date('Y');
            $latest = GoldLoan::where('company_id', $companyId)
                              ->where('loan_no', 'like', "GL-{$year}-%")
                              ->latest('id')
                              ->first();
            $count = 1;
            if ($latest) {
                $parts = explode('-', $latest->loan_no);
                $count = ((int) end($parts)) + 1;
            }
            $loanNo = 'GL-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $loan = GoldLoan::create([
                'company_id'            => $companyId,
                'customer_id'           => $request->customer_id,
                'loan_no'               => $loanNo,
                'gold_type'             => $request->gold_type,
                'gold_weight'           => $request->gold_weight,
                'gold_purity'           => $request->gold_purity,
                'gold_rate_per_gram'    => $request->gold_rate_per_gram,
                'gold_value'            => $goldValue,
                'loan_amount'           => $request->loan_amount,
                'interest_rate_monthly' => $request->interest_rate_monthly,
                'pledge_date'           => $request->pledge_date,
                'due_date'              => $request->due_date,
                'status'                => 'active',
            ]);

            foreach ($request->items as $item) {
                $loan->items()->create([
                    'item_name'   => $item['item_name'],
                    'weight'      => $item['weight'],
                    'purity'      => $item['purity'],
                    'description' => $item['description'] ?? null,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Gold loan created successfully.',
                'data'    => $loan->load('items')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create gold loan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified gold loan details.
     */
    public function show(int $id): JsonResponse
    {
        $loan = GoldLoan::with(['customer', 'items', 'payments'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $loan
        ]);
    }

    /**
     * Delete a gold loan.
     */
    public function destroy(int $id): JsonResponse
    {
        $loan = GoldLoan::findOrFail($id);

        if ($loan->status === 'closed') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a closed gold loan.'
            ], 422);
        }

        $loan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Gold loan record deleted successfully.'
        ]);
    }

    /**
     * Record a payment against the gold loan.
     */
    public function addPayment(Request $request, int $id): JsonResponse
    {
        $loan = GoldLoan::findOrFail($id);
        $companyId = $request->user()->company_id;

        if ($loan->status === 'closed' || $loan->status === 'auctioned') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot record payment on a closed or auctioned loan.'
            ], 422);
        }

        $request->validate([
            'payment_date'     => 'required|date',
            'principal_amount' => 'required|numeric|min:0',
            'interest_amount'  => 'required|numeric|min:0',
            'payment_method'   => 'required|in:cash,upi,card,bank',
        ]);

        if ($request->principal_amount == 0 && $request->interest_amount == 0) {
            return response()->json([
                'success' => false,
                'message' => 'Total payment amount must be greater than 0.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Generate receipt number RCP-YYYY-0001
            $year = date('Y');
            $latestPayment = GoldLoanPayment::where('company_id', $companyId)
                                            ->where('receipt_no', 'like', "RCP-{$year}-%")
                                            ->latest('id')
                                            ->first();
            $count = 1;
            if ($latestPayment) {
                $parts = explode('-', $latestPayment->receipt_no);
                $count = ((int) end($parts)) + 1;
            }
            $receiptNo = 'RCP-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $total = round($request->principal_amount + $request->interest_amount, 2);

            $payment = GoldLoanPayment::create([
                'loan_id'          => $loan->id,
                'company_id'       => $companyId,
                'payment_date'     => $request->payment_date,
                'principal_amount' => $request->principal_amount,
                'interest_amount'  => $request->interest_amount,
                'total_amount'     => $total,
                'payment_method'   => $request->payment_method,
                'receipt_no'       => $receiptNo,
            ]);

            // If principal payment meets or exceeds outstanding balance, close the loan
            $totalPrincipalPaid = $loan->payments()->sum('principal_amount');
            if ($totalPrincipalPaid >= $loan->loan_amount) {
                $loan->update(['status' => 'closed']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Repayment registered successfully.',
                'data'    => $payment
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to record repayment.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Auction off overdue gold assets.
     */
    public function auction(Request $request, int $id): JsonResponse
    {
        $loan = GoldLoan::findOrFail($id);

        if ($loan->status === 'closed') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot auction a closed gold loan.'
            ], 422);
        }

        $request->validate([
            'auction_date'   => 'required|date',
            'auction_amount' => 'required|numeric|min:0.01',
            'auction_notes'  => 'nullable|string|max:500',
        ]);

        $loan->update([
            'status'         => 'auctioned',
            'auction_date'   => $request->auction_date,
            'auction_amount' => $request->auction_amount,
            'auction_notes'  => $request->auction_notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Assets successfully registered as auctioned.',
            'data'    => $loan
        ]);
    }

    /**
     * Download Gold Loan Pledge PDF using customizable templates.
     */
    public function downloadPdf(int $id)
    {
        $loan = GoldLoan::with(['customer', 'items', 'payments'])->findOrFail($id);
        $company = request()->user()->company;

        // Fetch company's default invoice template for gold_loan module
        $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
            ->where('module', 'gold_loan')
            ->where('is_default', true)
            ->first();

        if (!$template) {
            $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
                ->where('module', 'gold_loan')
                ->first();
        }

        if (!$template) {
            $template = new \App\Models\InvoiceTemplate([
                'name' => 'Standard Default',
                'module' => 'gold_loan',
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

        // Map Gold Loan fields to match common invoice view parameters
        $loanData = new \stdClass();
        $loanData->customer = $loan->customer ?? new \stdClass();
        $loanData->loan_no = $loan->loan_no;
        $loanData->date = $loan->pledge_date;
        $loanData->due_date = $loan->due_date;
        $loanData->principal_amount = $loan->loan_amount;
        $loanData->interest_rate_percent = $loan->interest_rate_monthly;
        
        // Calculate duration and interest dynamically
        $pledgeDate = Carbon::parse($loan->pledge_date);
        $dueDate = Carbon::parse($loan->due_date);
        $loanData->duration_days = max(1, $pledgeDate->diffInDays($dueDate));
        
        $monthlyInt = $loan->loan_amount * ($loan->interest_rate_monthly / 100);
        $dailyInt = $monthlyInt / 30;
        $loanData->interest_amount = round($dailyInt * $loanData->duration_days, 2);
        
        $loanData->pledged_items = $loan->items->map(function($i) {
            return "{$i->item_name} ({$i->weight}g, {$i->purity})";
        })->implode(', ');
        
        $loanData->gross_weight_gms = $loan->gold_weight;
        $loanData->net_weight_gms = $loan->gold_weight * 0.93; // simulated net weight
        $loanData->notes = "Gold Type: " . ucfirst($loan->gold_type) . ". Rate/Gram: ₹" . number_format($loan->gold_rate_per_gram, 2);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice.master', [
            'template' => $template,
            'sections' => $template->sections,
            'company'  => $company,
            'data'     => $loanData,
            'module'   => 'gold_loan',
        ]);

        $pdf->setPaper($paperSize, $template->orientation);

        return $pdf->download("GoldLoan_{$loan->loan_no}.pdf");
    }
}

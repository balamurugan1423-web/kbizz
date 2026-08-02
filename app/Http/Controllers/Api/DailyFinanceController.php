<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyFinanceLoan;
use App\Models\Customer;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DailyFinanceController extends Controller
{
    /**
     * Display a listing of the daily finance loans.
     */
    public function index(Request $request)
    {
        $query = DailyFinanceLoan::with('customer');

        // Filter by Status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by Customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        // Filter by Date
        if ($request->filled('loan_date')) {
            $query->whereDate('loan_date', $request->input('loan_date'));
        }

        // Filter by Search (Customer Name)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        $loans = $query->orderBy('id', 'desc')->paginate(15);

        return response()->json($loans);
    }

    /**
     * Store a newly created daily finance loan (Morning Creation).
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id'           => 'required|exists:customers,id',
            'principal_amount'      => 'required|numeric|min:1',
            'interest_rate_percent' => 'required|numeric|min:0',
        ]);

        $companyId = auth()->user()->company_id;

        // Generate sequential loan number for the day
        $todayStr = Carbon::today()->format('Ymd');
        $dailyCount = DailyFinanceLoan::whereDate('created_at', Carbon::today())->count();
        $sequence = str_pad($dailyCount + 1, 3, '0', STR_PAD_LEFT);
        $loanNo = 'DF-' . $todayStr . '-' . $sequence;

        $loan = DailyFinanceLoan::create([
            'company_id'            => $companyId,
            'customer_id'           => $request->input('customer_id'),
            'loan_no'               => $loanNo,
            'loan_date'             => Carbon::today(),
            'principal_amount'      => $request->input('principal_amount'),
            'interest_rate_percent' => $request->input('interest_rate_percent'),
            'status'                => 'pending',
            'disbursed_at'          => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Daily loan created successfully (Morning).',
            'data'    => $loan->load('customer'),
        ], 201);
    }

    /**
     * Update/Edit a daily finance loan.
     */
    public function update(Request $request, $id)
    {
        $loan = DailyFinanceLoan::findOrFail($id);

        $request->validate([
            'customer_id'           => 'required|exists:customers,id',
            'principal_amount'      => 'required|numeric|min:1',
            'interest_rate_percent' => 'required|numeric|min:0',
        ]);

        if ($loan->status === 'collected') {
            $interest = round($request->input('principal_amount') * ($request->input('interest_rate_percent') / 100), 2);
            $gst = round($interest * 0.18, 2);
            $total = round($request->input('principal_amount') + $interest + $gst, 2);

            $loan->update([
                'customer_id'           => $request->input('customer_id'),
                'principal_amount'      => $request->input('principal_amount'),
                'interest_rate_percent' => $request->input('interest_rate_percent'),
                'interest_amount'       => $interest,
                'gst_amount'            => $gst,
                'total_collectable'     => $total,
            ]);
        } else {
            $loan->update([
                'customer_id'           => $request->input('customer_id'),
                'principal_amount'      => $request->input('principal_amount'),
                'interest_rate_percent' => $request->input('interest_rate_percent'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Daily loan updated successfully.',
            'data'    => $loan->load('customer'),
        ]);
    }

    /**
     * Collect payment for the loan (Evening Collection).
     */
    public function collect(Request $request, $id)
    {
        $loan = DailyFinanceLoan::findOrFail($id);

        if ($loan->status === 'collected') {
            return response()->json([
                'success' => false,
                'message' => 'Payment has already been collected for this loan.',
            ], 422);
        }

        $request->validate([
            'principal_amount'      => 'nullable|numeric|min:0',
            'interest_rate_percent' => 'nullable|numeric|min:0',
            'interest_amount'       => 'nullable|numeric|min:0',
            'gst_amount'            => 'nullable|numeric|min:0',
            'total_collectable'     => 'nullable|numeric|min:0',
        ]);

        $principal = $request->filled('principal_amount') ? $request->input('principal_amount') : $loan->principal_amount;
        $rate = $request->filled('interest_rate_percent') ? $request->input('interest_rate_percent') : $loan->interest_rate_percent;

        $interestAmount = $request->filled('interest_amount') ? $request->input('interest_amount') : round($principal * ($rate / 100), 2);
        $gstAmount = $request->filled('gst_amount') ? $request->input('gst_amount') : round($interestAmount * 0.18, 2);
        $totalCollectable = $request->filled('total_collectable') ? $request->input('total_collectable') : round($principal + $interestAmount + $gstAmount, 2);

        $loan->update([
            'principal_amount'      => $principal,
            'interest_rate_percent' => $rate,
            'interest_amount'       => $interestAmount,
            'gst_rate'              => 18.00,
            'gst_amount'            => $gstAmount,
            'total_collectable'     => $totalCollectable,
            'status'                => 'collected',
            'collected_at'          => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Daily payment collected successfully (Evening).',
            'data'    => $loan->load('customer'),
        ]);
    }

    /**
     * Display daily dashboard parameters.
     */
    public function dashboard(Request $request)
    {
        $filterType = $request->input('filter_type', 'today'); // 'today', 'date', 'year', 'all'
        
        $queryDisbursed = DailyFinanceLoan::query();
        $queryCollected = DailyFinanceLoan::where('status', 'collected');
        $queryPending = DailyFinanceLoan::where('status', 'pending');

        if ($filterType === 'today') {
            $today = Carbon::today();
            $queryDisbursed->whereDate('loan_date', $today);
            $queryCollected->whereDate('collected_at', $today);
            $queryPending->whereDate('loan_date', $today);
        } elseif ($filterType === 'date' && $request->filled('date')) {
            $date = Carbon::parse($request->input('date'));
            $queryDisbursed->whereDate('loan_date', $date);
            $queryCollected->whereDate('collected_at', $date);
            $queryPending->whereDate('loan_date', $date);
        } elseif ($filterType === 'year' && $request->filled('year')) {
            $year = $request->integer('year');
            $queryDisbursed->whereYear('loan_date', $year);
            $queryCollected->whereYear('collected_at', $year);
            $queryPending->whereYear('loan_date', $year);
        }

        $disbursedAmount = $queryDisbursed->sum('principal_amount');
        $collectedAmount = $queryCollected->sum('total_collectable');
        $interestAmount = $queryCollected->sum('interest_amount');
        $gstAmount = $queryCollected->sum('gst_amount');
        $pendingCount = $queryPending->count();

        // Cumulative (All-Time) Metrics
        $totalDisbursed = DailyFinanceLoan::sum('principal_amount');
        $totalCollected = DailyFinanceLoan::where('status', 'collected')->sum('total_collectable');
        $totalInterest = DailyFinanceLoan::where('status', 'collected')->sum('interest_amount');
        $totalGst = DailyFinanceLoan::where('status', 'collected')->sum('gst_amount');
        $outstandingPrincipal = DailyFinanceLoan::whereIn('status', ['pending', 'overdue'])->sum('principal_amount');

        return response()->json([
            'success' => true,
            'data'    => [
                'disbursed_today'       => (float)$disbursedAmount,
                'collected_today'       => (float)$collectedAmount,
                'interest_today'        => (float)$interestAmount,
                'gst_today'             => (float)$gstAmount,
                'disbursed_amount'      => (float)$disbursedAmount,
                'collected_amount'      => (float)$collectedAmount,
                'pending_count'         => (int)$pendingCount,
                'interest_amount'       => (float)$interestAmount,
                'gst_amount'            => (float)$gstAmount,
                'total_disbursed'       => (float)$totalDisbursed,
                'total_collected'       => (float)$totalCollected,
                'total_interest'        => (float)$totalInterest,
                'total_gst'             => (float)$totalGst,
                'outstanding_principal' => (float)$outstandingPrincipal,
            ]
        ]);
    }

    /**
     * Generate daily/monthly financial reports.
     */
    public function reports(Request $request)
    {
        // Interest Income over the last 30 days
        $thirtyDaysAgo = Carbon::today()->subDays(30);
        $dailyIncome = DailyFinanceLoan::select(
                DB::raw('DATE(collected_at) as date'),
                DB::raw('SUM(interest_amount) as interest'),
                DB::raw('SUM(gst_amount) as gst'),
                DB::raw('SUM(total_collectable) as total')
            )
            ->where('status', 'collected')
            ->where('collected_at', '>=', $thirtyDaysAgo)
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        // GST Collected report aggregated by month for the current year
        $startOfYear = Carbon::now()->startOfYear();
        $monthlyGst = DailyFinanceLoan::select(
                DB::raw('MONTH(collected_at) as month'),
                DB::raw('SUM(interest_amount) as interest'),
                DB::raw('SUM(gst_amount) as gst')
            )
            ->where('status', 'collected')
            ->where('collected_at', '>=', $startOfYear)
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'daily_income' => $dailyIncome,
                'monthly_gst'  => $monthlyGst,
            ]
        ]);
    }

    /**
     * Download Morning Loan Disbursement PDF Receipt.
     */
    public function downloadDisbursementReceipt($id)
    {
        $loan = DailyFinanceLoan::with('customer')->findOrFail($id);
        $company = auth()->user()->company;

        // Fetch company's default invoice template for daily_finance module
        $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
            ->where('module', 'daily_finance')
            ->where('is_default', true)
            ->first();

        if (!$template) {
            $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
                ->where('module', 'daily_finance')
                ->first();
        }

        if (!$template) {
            $template = new \App\Models\InvoiceTemplate([
                'name' => 'Standard Default',
                'module' => 'daily_finance',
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

        // Map Daily Finance fields to match common invoice view parameters
        $receiptData = clone $loan;
        $receiptData->date = $loan->loan_date;
        $receiptData->total = $loan->principal_amount;
        $receiptData->subtotal = $loan->principal_amount;
        $receiptData->gst_amount = 0;
        $receiptData->interest_amount = 0;
        $receiptData->total_collectable = $loan->principal_amount;
        $receiptData->payment_mode = 'Disbursement';

        $pdf = Pdf::loadView('pdf.invoice.master', [
            'template' => $template,
            'sections' => $template->sections,
            'company'  => $company,
            'data'     => $receiptData,
            'module'   => 'daily_finance',
        ]);

        $pdf->setPaper($paperSize, $template->orientation);

        return $pdf->download('Disbursement_Receipt_' . $loan->loan_no . '.pdf');
    }

    /**
     * Download Evening GST Tax Invoice PDF.
     */
    public function downloadGstInvoice($id)
    {
        $loan = DailyFinanceLoan::with('customer')->findOrFail($id);

        if ($loan->status !== 'collected') {
            return response()->json([
                'success' => false,
                'message' => 'Invoice can only be generated for collected loans.',
            ], 422);
        }

        $company = auth()->user()->company;

        // Fetch company's default invoice template for daily_finance module
        $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
            ->where('module', 'daily_finance')
            ->where('is_default', true)
            ->first();

        if (!$template) {
            $template = \App\Models\InvoiceTemplate::where('company_id', $company->id)
                ->where('module', 'daily_finance')
                ->first();
        }

        if (!$template) {
            $template = new \App\Models\InvoiceTemplate([
                'name' => 'Standard Default',
                'module' => 'daily_finance',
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

        // Map Daily Finance fields to match common invoice view parameters
        $invoiceData = clone $loan;
        $invoiceData->date = $loan->collected_at;
        $invoiceData->total = $loan->total_collectable;
        $invoiceData->subtotal = $loan->principal_amount;
        $invoiceData->payment_mode = 'Collected';

        $pdf = Pdf::loadView('pdf.invoice.master', [
            'template' => $template,
            'sections' => $template->sections,
            'company'  => $company,
            'data'     => $invoiceData,
            'module'   => 'daily_finance',
        ]);

        $pdf->setPaper($paperSize, $template->orientation);

        return $pdf->download('GST_Invoice_' . $loan->loan_no . '.pdf');
    }

    /**
     * Delete morning daily finance loan.
     */
    public function destroy($id)
    {
        $loan = DailyFinanceLoan::findOrFail($id);
        $loan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Daily finance loan deleted successfully.'
        ]);
    }
}

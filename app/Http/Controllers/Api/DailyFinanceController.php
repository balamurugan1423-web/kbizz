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

        // Calculations
        $principal = $loan->principal_amount;
        $rate = $loan->interest_rate_percent;

        $interestAmount = round($principal * ($rate / 100), 2);
        $gstAmount = round($interestAmount * 0.18, 2);
        $totalCollectable = round($principal + $interestAmount + $gstAmount, 2);

        $loan->update([
            'interest_amount'   => $interestAmount,
            'gst_rate'          => 18.00,
            'gst_amount'        => $gstAmount,
            'total_collectable' => $totalCollectable,
            'status'            => 'collected',
            'collected_at'      => Carbon::now(),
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
        $today = Carbon::today();

        // Disbursed Today (Morning principal sum)
        $disbursedToday = DailyFinanceLoan::whereDate('loan_date', $today)
            ->sum('principal_amount');

        // Collected Today (Evening total collected sum)
        $collectedToday = DailyFinanceLoan::whereDate('collected_at', $today)
            ->where('status', 'collected')
            ->sum('total_collectable');

        // Pending Collections Count
        $pendingCount = DailyFinanceLoan::where('status', 'pending')->count();

        // Interest Earned Today
        $interestToday = DailyFinanceLoan::whereDate('collected_at', $today)
            ->where('status', 'collected')
            ->sum('interest_amount');

        // GST Collected Today
        $gstToday = DailyFinanceLoan::whereDate('collected_at', $today)
            ->where('status', 'collected')
            ->sum('gst_amount');

        return response()->json([
            'success' => true,
            'data'    => [
                'disbursed_today'   => (float)$disbursedToday,
                'collected_today'   => (float)$collectedToday,
                'pending_count'     => (int)$pendingCount,
                'interest_today'    => (float)$interestToday,
                'gst_today'         => (float)$gstToday,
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

        $pdf = Pdf::loadView('pdf.disbursement_receipt', [
            'loan'    => $loan,
            'company' => $company
        ]);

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

        $pdf = Pdf::loadView('pdf.gst_invoice', [
            'loan'    => $loan,
            'company' => $company
        ]);

        return $pdf->download('GST_Invoice_' . $loan->loan_no . '.pdf');
    }
}

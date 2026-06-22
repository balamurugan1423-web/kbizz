<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Expense;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Constructor setting up RBAC policies.
     */
    public function __construct()
    {
        $this->middleware('permission:reports.read');
    }

    /**
     * Helper to resolve date range from request parameters.
     */
    private function resolveDateRange(Request $request): array
    {
        $startDate = $request->input('start_date', date('Y-m-01')); // default: first day of current month
        $endDate = $request->input('end_date', date('Y-m-t'));     // default: last day of current month
        return [$startDate, $endDate];
    }

    /**
     * Generate Profit & Loss statement data (Accrual vs Cash basis).
     */
    public function profitLoss(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;
        list($startDate, $endDate) = $this->resolveDateRange($request);

        // 1. Accrual Basis Revenue (Total sent/paid invoices within date range)
        $accrualRevenue = (float) Invoice::where('company_id', $companyId)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('total');

        // 2. Cash Basis Revenue (Total payment receipts within date range)
        $cashRevenue = (float) Payment::where('company_id', $companyId)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->sum('amount');

        // 3. Operating Expenses (Total expenses within date range)
        $totalExpenses = (float) Expense::where('company_id', $companyId)
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('amount');

        // Calculate Net Profits
        $netProfitAccrual = $accrualRevenue - $totalExpenses;
        $netProfitCash = $cashRevenue - $totalExpenses;

        return response()->json([
            'success' => true,
            'data'    => [
                'start_date'         => $startDate,
                'end_date'           => $endDate,
                'accrual_revenue'    => $accrualRevenue,
                'cash_revenue'       => $cashRevenue,
                'total_expenses'     => $totalExpenses,
                'net_profit_accrual' => $netProfitAccrual,
                'net_profit_cash'    => $netProfitCash,
            ]
        ]);
    }

    /**
     * Generate Sales Ledger analytics and Product Leaderboards.
     */
    public function sales(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;
        list($startDate, $endDate) = $this->resolveDateRange($request);

        // 1. Overall billing aggregates
        $totals = DB::table('invoices')
            ->where('company_id', $companyId)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereBetween('date', [$startDate, $endDate])
            ->select(
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('SUM(subtotal) as total_subtotal'),
                DB::raw('SUM(gst_amount) as total_gst'),
                DB::raw('SUM(discount) as total_discount'),
                DB::raw('SUM(total) as total_revenue')
            )
            ->first();

        // 2. Product sales leaderboard
        $leaderboard = DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.company_id', $companyId)
            ->whereNotIn('invoices.status', ['draft', 'cancelled'])
            ->whereBetween('invoices.date', [$startDate, $endDate])
            ->select(
                'invoice_items.product_id',
                'invoice_items.description',
                DB::raw('SUM(invoice_items.quantity) as qty_sold'),
                DB::raw('SUM(invoice_items.total) as revenue')
            )
            ->groupBy('invoice_items.product_id', 'invoice_items.description')
            ->orderBy('qty_sold', 'desc')
            ->take(15)
            ->get()
            ->map(function ($item) {
                return [
                    'product_id'  => $item->product_id,
                    'description' => $item->description,
                    'qty_sold'    => (float) $item->qty_sold,
                    'revenue'     => (float) $item->revenue,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => [
                'start_date'   => $startDate,
                'end_date'     => $endDate,
                'invoice_count'=> (int) ($totals->invoice_count ?? 0),
                'subtotal'     => (float) ($totals->total_subtotal ?? 0),
                'gst_amount'   => (float) ($totals->total_gst ?? 0),
                'discount'     => (float) ($totals->total_discount ?? 0),
                'total'        => (float) ($totals->total_revenue ?? 0),
                'leaderboard'  => $leaderboard,
            ]
        ]);
    }

    /**
     * Generate Expenses breakdown by category.
     */
    public function expenses(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;
        list($startDate, $endDate) = $this->resolveDateRange($request);

        // 1. Total expense sum
        $totalExpenses = (float) Expense::where('company_id', $companyId)
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('amount');

        // 2. Category aggregates
        $categoriesBreakdown = DB::table('expenses')
            ->where('company_id', $companyId)
            ->whereBetween('date', [$startDate, $endDate])
            ->select(
                'category',
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('COUNT(*) as txn_count')
            )
            ->groupBy('category')
            ->orderBy('total_amount', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'category'     => $item->category,
                    'total_amount' => (float) $item->total_amount,
                    'txn_count'    => (int) $item->txn_count,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => [
                'start_date'     => $startDate,
                'end_date'       => $endDate,
                'total_expenses' => $totalExpenses,
                'breakdown'      => $categoriesBreakdown,
            ]
        ]);
    }

    /**
     * Generate Real-time Inventory assets valuation.
     */
    public function inventory(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        // 1. Asset valuations (Cost vs Retail values)
        $valuation = DB::table('products')
            ->where('company_id', $companyId)
            ->select(
                DB::raw('COUNT(*) as product_count'),
                DB::raw('SUM(stock_quantity) as total_stock_qty'),
                DB::raw('SUM(stock_quantity * purchase_price) as cost_valuation'),
                DB::raw('SUM(stock_quantity * sale_price) as retail_valuation')
            )
            ->first();

        // 2. Out of stock & Low stock counts
        $outOfStockCount = Product::where('company_id', $companyId)
            ->where('stock_quantity', '<=', 0)
            ->count();

        $lowStockCount = Product::where('company_id', $companyId)
            ->where('stock_quantity', '>', 0)
            ->where('stock_quantity', '<=', DB::raw('min_stock'))
            ->count();

        // 3. Low stock details list
        $lowStockList = Product::where('company_id', $companyId)
            ->where('stock_quantity', '<=', DB::raw('min_stock'))
            ->orderBy('stock_quantity', 'asc')
            ->take(15)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'product_count'    => (int) ($valuation->product_count ?? 0),
                'total_stock_qty'  => (float) ($valuation->total_stock_qty ?? 0),
                'cost_valuation'   => (float) ($valuation->cost_valuation ?? 0),
                'retail_valuation' => (float) ($valuation->retail_valuation ?? 0),
                'out_of_stock'     => $outOfStockCount,
                'low_stock'        => $lowStockCount,
                'low_stock_list'   => $lowStockList,
            ]
        ]);
    }
}

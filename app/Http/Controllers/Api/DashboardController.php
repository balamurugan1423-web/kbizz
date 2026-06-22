<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Expense;
use App\Models\GoldLoan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * GET /api/dashboard/summary
     */
    public function summary(): JsonResponse
    {
        $totalRevenue = (float) Payment::sum('amount');
        
        $totalInvoiced = (float) Invoice::where('status', '!=', 'draft')
                                      ->where('status', '!=', 'cancelled')
                                      ->sum('total');
        
        $receivables = max(0.0, $totalInvoiced - $totalRevenue);
        
        // Payables: placeholder or total unpaid expenses (if catalog tracks payables, else 0)
        $payables = 0.0;

        // Alerts count
        $lowStockCount = Product::whereColumn('stock_quantity', '<=', 'min_stock')->count();
        $dueLoansCount = GoldLoan::where('status', 'active')
                                 ->where('due_date', '<=', Carbon::today())
                                 ->count();
        
        $alertsCount = $lowStockCount + $dueLoansCount;

        return response()->json([
          'success' => true,
          'data' => [
            'total_revenue' => $totalRevenue,
            'receivables'   => $receivables,
            'payables'      => $payables,
            'alerts_count'  => $alertsCount,
          ]
        ]);
    }

    /**
     * GET /api/dashboard/revenue-chart
     */
    public function revenueChart(): JsonResponse
    {
        $chartData = [];
        
        // Generate last 6 months
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::today()->subMonths($i);
            $monthStart = $date->copy()->startOfMonth();
            $monthEnd = $date->copy()->endOfMonth();
            $monthLabel = $date->format('M Y');

            $revenue = (float) Payment::whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount');
            $expenses = (float) Expense::whereBetween('date', [$monthStart, $monthEnd])->sum('amount');

            $chartData[] = [
                'month'    => $monthLabel,
                'revenue'  => $revenue,
                'expenses' => $expenses,
            ];
        }

        return response()->json([
            'success' => true,
            'chart_data' => $chartData,
        ]);
    }

    /**
     * GET /api/dashboard/alerts
     */
    public function alerts(): JsonResponse
    {
        $alerts = [];

        // Low stock alerts
        $lowStock = Product::whereColumn('stock_quantity', '<=', 'min_stock')->get();
        foreach ($lowStock as $prod) {
            $alerts[] = [
                'type'     => 'low_stock',
                'severity' => 'warning',
                'message'  => "Product '{$prod->name}' is low in stock ({$prod->stock_quantity} remaining).",
                'date'     => now()->toDateString(),
            ];
        }

        // Overdue loans
        $dueLoans = GoldLoan::with('customer')
                            ->where('status', 'active')
                            ->where('due_date', '<=', Carbon::today())
                            ->get();
        foreach ($dueLoans as $loan) {
            $customerName = $loan->customer->name ?? 'Unknown Customer';
            $alerts[] = [
                'type'     => 'loan_due',
                'severity' => 'danger',
                'message'  => "Gold Loan #{$loan->loan_no} for {$customerName} is overdue since {$loan->due_date->format('Y-m-d')}.",
                'date'     => $loan->due_date->toDateString(),
            ];
        }

        return response()->json([
            'success' => true,
            'alerts'  => $alerts,
        ]);
    }

    /**
     * GET /api/dashboard/recent-invoices
     */
    public function recentInvoices(): JsonResponse
    {
        $invoices = Invoice::with('customer')
                           ->orderBy('created_at', 'desc')
                           ->limit(5)
                           ->get()
                           ->map(function ($inv) {
                               return [
                                   'id'            => $inv->id,
                                   'invoice_no'    => $inv->invoice_no,
                                   'customer_name' => $inv->customer->name ?? 'Walk-in Customer',
                                   'total'         => (float) $inv->total,
                                   'status'        => $inv->status,
                                   'date'          => $inv->date->toDateString(),
                               ];
                           });

        return response()->json([
            'success'  => true,
            'invoices' => $invoices,
        ]);
    }

    /**
     * GET /api/dashboard/low-stock
     */
    public function lowStock(): JsonResponse
    {
        $products = Product::whereColumn('stock_quantity', '<=', 'min_stock')
                           ->limit(5)
                           ->get();

        return response()->json([
            'success'  => true,
            'products' => $products,
        ]);
    }

    /**
     * GET /api/dashboard/gold-loans-due
     */
    public function goldLoansDue(): JsonResponse
    {
        $loans = GoldLoan::with('customer')
                         ->where('status', 'active')
                         ->where('due_date', '<=', Carbon::today())
                         ->limit(5)
                         ->get();

        return response()->json([
            'success' => true,
            'loans'   => $loans,
        ]);
    }
}

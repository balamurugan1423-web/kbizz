<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\SubscriptionPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SuperAdminController extends Controller
{
    /**
     * List all registered tenant companies with filters and search.
     */
    public function companies(Request $request): JsonResponse
    {
        $query = Company::query()
            ->select('companies.*')
            ->withCount(['users', 'invoices', 'payments'])
            ->addSelect([
                'last_login_at' => \App\Models\User::select('last_login_at')
                    ->whereColumn('company_id', 'companies.id')
                    ->orderByDesc('last_login_at')
                    ->limit(1)
            ]);

        // Search filter (company name, email, phone)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('subscription_status', $request->input('status'));
        }

        // Plan filter
        if ($request->filled('plan')) {
            $query->where('plan', $request->input('plan'));
        }

        $companies = $query->latest('id')->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'data'    => $companies,
        ]);
    }

    /**
     * Get specific company details.
     */
    public function companyDetails(int $id): JsonResponse
    {
        $company = Company::withCount(['users', 'invoices', 'payments', 'customers'])->findOrFail($id);
        
        // Fetch subscription payments history
        $payments = SubscriptionPayment::where('company_id', $id)->latest()->get();

        // Fetch company admin users
        $admins = \App\Models\User::where('company_id', $id)
                                  ->where('role', 'admin')
                                  ->get();

        // Fetch all staff users
        $staff = \App\Models\User::where('company_id', $id)->get();

        // Fetch recent audit activity
        $recentActivity = \App\Models\AuditLog::where('company_id', $id)
            ->with('user')
            ->latest()
            ->take(10)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'company'         => $company,
                'payments'        => $payments,
                'admins'          => $admins,
                'staff'           => $staff,
                'recent_activity' => $recentActivity,
            ],
        ]);
    }

    /**
     * Update tenant company subscription settings.
     */
    public function updateCompany(Request $request, int $id): JsonResponse
    {
        $company = Company::findOrFail($id);

        $request->validate([
            'plan'                => 'required|in:basic,standard,premium',
            'subscription_status' => 'required|in:trial,active,expired,cancelled',
            'trial_ends_at'       => 'nullable|date',
        ]);

        $company->update([
            'plan'                => $request->plan,
            'subscription_status' => $request->subscription_status,
            'trial_ends_at'       => $request->trial_ends_at ? Carbon::parse($request->trial_ends_at) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Company settings updated successfully.',
            'data'    => $company,
        ]);
    }

    /**
     * Update allowed modules/permissions for a company.
     */
    public function updateCompanyPermissions(Request $request, int $id): JsonResponse
    {
        $company = Company::findOrFail($id);

        $request->validate([
            'allowed_modules' => 'required|array',
            'allowed_modules.*' => 'string',
        ]);

        $company->update([
            'allowed_modules' => $request->allowed_modules,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Company permissions/modules updated successfully.',
            'data'    => $company,
        ]);
    }

    /**
     * Delete/Deactivate a tenant company.
     */
    public function deleteCompany(int $id): JsonResponse
    {
        $company = Company::findOrFail($id);
        
        DB::beginTransaction();
        try {
            $company->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Tenant company deleted successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete company: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get platform revenue metrics and history.
     */
    public function revenueStats(Request $request): JsonResponse
    {
        // Total platform earnings
        $totalEarnings = (float) SubscriptionPayment::where('status', 'paid')->sum('amount');

        // Estimate MRR (payments in the last 30 days)
        $mrr = (float) SubscriptionPayment::where('status', 'paid')
                                          ->where('created_at', '>=', now()->subDays(30))
                                          ->sum('amount');

        // Total registered companies
        $totalCompanies = Company::count();
        $activeCompanies = Company::whereIn('subscription_status', ['trial', 'active'])->count();

        // Plans breakdown
        $plansBreakdown = Company::select('plan', DB::raw('count(*) as count'))
                                 ->groupBy('plan')
                                 ->get()
                                 ->pluck('count', 'plan')
                                 ->toArray();
        $plansBreakdown = array_merge([
            'basic' => 0,
            'standard' => 0,
            'premium' => 0
        ], $plansBreakdown);

        // Status breakdown
        $statusBreakdown = Company::select('subscription_status', DB::raw('count(*) as count'))
                                  ->groupBy('subscription_status')
                                  ->get()
                                  ->pluck('count', 'subscription_status')
                                  ->toArray();
        $statusBreakdown = array_merge([
            'trial' => 0,
            'active' => 0,
            'expired' => 0,
            'cancelled' => 0
        ], $statusBreakdown);

        // Successful Payment history across all tenants
        $paymentHistory = SubscriptionPayment::with('company')
                                             ->where('status', 'paid')
                                             ->latest()
                                             ->paginate($request->integer('per_page', 10));

        // Generate last 6 months revenue chart points
        $chartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = now()->subMonths($i)->endOfMonth();
            
            $monthlySum = (float) SubscriptionPayment::where('status', 'paid')
                                                     ->whereBetween('created_at', [$monthStart, $monthEnd])
                                                     ->sum('amount');
            
            $chartData[] = [
                'month' => $monthStart->format('M Y'),
                'amount' => $monthlySum
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'total_earnings'   => $totalEarnings,
                'mrr'              => $mrr,
                'total_companies'  => $totalCompanies,
                'active_companies' => $activeCompanies,
                'plans_breakdown'  => $plansBreakdown,
                'status_breakdown' => $statusBreakdown,
                'payment_history'  => $paymentHistory,
                'chart_data'       => $chartData,
            ]
        ]);
    }
}

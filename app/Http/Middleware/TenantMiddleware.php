<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role !== 'super_admin') {
            $company = $user->company;

            if (!$company) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tenant company context not found.',
                ], 403);
            }

            // Check if subscription has expired
            if ($company->subscription_status === 'expired') {
                return response()->json([
                    'success' => false,
                    'message' => 'Your subscription has expired. Please renew to continue.',
                    'code'    => 'SUBSCRIPTION_EXPIRED',
                ], 403);
            }

            // Check if trial has ended
            if ($company->subscription_status === 'trial' && $company->trial_ends_at?->isPast()) {
                // Auto-update status to expired
                $company->update(['subscription_status' => 'expired']);

                return response()->json([
                    'success' => false,
                    'message' => 'Your free trial has ended. Please subscribe to continue.',
                    'code'    => 'TRIAL_EXPIRED',
                ], 403);
            }

            // Gating modules by company allowed_modules
            $path = $request->path();
            if (str_starts_with($path, 'api/')) {
                $path = substr($path, 4);
            }

            $moduleMap = [
                'customers'     => 'customers',
                'products'      => 'products',
                'invoices'      => 'invoices',
                'payments'      => 'payments',
                'expenses'      => 'expenses',
                'restaurant'    => 'restaurant',
                'gold-loans'    => 'gold-loans',
                'chit-groups'   => 'chit-fund',
                'daily-finance' => 'daily-finance',
                'settings/sms'  => 'settings/sms',
                'reports'       => 'reports',
                'audit-logs'    => 'audit-logs',
                'dashboard'     => 'dashboard',
            ];

            foreach ($moduleMap as $routePrefix => $moduleKey) {
                if (str_starts_with($path, $routePrefix)) {
                    $allowed = $company->allowed_modules;
                    if (!is_array($allowed) || !in_array($moduleKey, $allowed)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Your company does not have permission to access the ' . ucwords(str_replace('-', ' ', $moduleKey)) . ' module.',
                            'code'    => 'MODULE_UNAUTHORIZED',
                        ], 403);
                    }
                    break;
                }
            }
        }

        return $next($request);
    }
}

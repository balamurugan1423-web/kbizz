<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\AdminImpersonation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckImpersonation
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token) {
            $impersonation = AdminImpersonation::where('token', $token)
                ->where('expires_at', '>', now())
                ->whereNull('exited_at')
                ->first();

            if ($impersonation) {
                $user = User::find($impersonation->impersonated_user_id);

                if ($user) {
                    // Set user context for active request on default & Sanctum guards
                    Auth::setUser($user);
                    Auth::guard('sanctum')->setUser($user);

                    // Attach attributes for tracking and auditing
                    $request->attributes->set('is_impersonated', true);
                    $request->attributes->set('impersonator_id', $impersonation->super_admin_id);
                    $request->attributes->set('impersonation_expires_at', $impersonation->expires_at->toIso8601String());

                    // Security: Block financial mutations in read-only mode
                    $isMutation = in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE']);
                    if ($isMutation && config('impersonation.read_only_financials', true)) {
                        $path = $request->path();
                        $financialModules = ['invoices', 'payments', 'expenses', 'gold-loans', 'chit-groups', 'daily-finance'];

                        foreach ($financialModules as $module) {
                            if (str_contains($path, $module)) {
                                return response()->json([
                                    'success' => false,
                                    'message' => 'Financial transactions are disabled during impersonation (read-only mode).',
                                    'code' => 'IMPERSONATION_READ_ONLY',
                                ], 403);
                            }
                        }
                    }
                }
            }
        }

        return $next($request);
    }
}

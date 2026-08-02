<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Models\AdminImpersonation;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminImpersonationController extends Controller
{
    /**
     * POST /api/v1/admin/companies/{id}/impersonate
     * Generate a temporary impersonation token for the target company.
     */
    public function loginAsCompany(Request $request, int $id): JsonResponse
    {
        // 1. Ensure the user is a super admin
        $superAdmin = $request->user();
        if (!$superAdmin || $superAdmin->role !== 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only Super Admins can impersonate.',
            ], 403);
        }

        // 2. Find the target company
        $company = Company::findOrFail($id);

        // 3. Find target company's admin user
        $companyAdmin = User::where('company_id', $id)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->first();

        // Fallback: Find any active user in the company if no admin is defined
        if (!$companyAdmin) {
            $companyAdmin = User::where('company_id', $id)
                ->where('status', 'active')
                ->first();
        }

        if (!$companyAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot impersonate. This company has no active users.',
            ], 400);
        }

        // Security: Cannot impersonate another super admin
        if ($companyAdmin->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Security restriction. Cannot impersonate another Super Admin.',
            ], 400);
        }

        // 4. Generate impersonation token and expiry (15 mins)
        $token = Str::random(64);
        $lifetime = config('impersonation.token_lifetime_minutes', 15);
        $expiresAt = now()->addMinutes($lifetime);

        // 5. Store in admin_impersonations
        $impersonation = AdminImpersonation::create([
            'super_admin_id'       => $superAdmin->id,
            'company_id'           => $company->id,
            'impersonated_user_id' => $companyAdmin->id,
            'token'                => $token,
            'expires_at'           => $expiresAt,
            'ip_address'           => $request->ip(),
            'user_agent'           => $request->userAgent(),
        ]);

        // 6. Audit log the impersonation start
        AuditLog::create([
            'company_id'      => $company->id,
            'user_id'         => $companyAdmin->id,
            'impersonated_by' => $superAdmin->id,
            'action'          => 'impersonate_start',
            'model'           => 'Company',
            'record_id'       => $company->id,
            'new_values'      => [
                'super_admin_name'  => $superAdmin->name,
                'super_admin_email' => $superAdmin->email,
                'company_name'      => $company->name,
                'admin_email'       => $companyAdmin->email,
            ],
            'ip_address'      => $request->ip(),
            'user_agent'      => $request->userAgent(),
        ]);

        return response()->json([
            'success'                => true,
            'message'                => 'Impersonation session established.',
            'token'                  => $token,
            'expires_at'             => $expiresAt->toIso8601String(),
            'company_name'           => $company->name,
            'impersonated_user_name' => $companyAdmin->name,
            'impersonated_user_role' => $companyAdmin->role,
        ]);
    }

    /**
     * POST /api/v1/admin/impersonation/exit
     * Terminate the active impersonation session.
     */
    public function exitImpersonation(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'No active token.',
            ], 400);
        }

        $impersonation = AdminImpersonation::where('token', $token)
            ->whereNull('exited_at')
            ->first();

        if (!$impersonation) {
            return response()->json([
                'success' => false,
                'message' => 'No active impersonation session found for this token.',
            ], 400);
        }

        // Update exited_at in database
        $impersonation->update([
            'exited_at' => now(),
        ]);

        // Audit log the impersonation end
        $superAdmin = User::find($impersonation->super_admin_id);
        $company = Company::find($impersonation->company_id);

        AuditLog::create([
            'company_id'      => $impersonation->company_id,
            'user_id'         => $impersonation->impersonated_user_id,
            'impersonated_by' => $impersonation->super_admin_id,
            'action'          => 'impersonate_exit',
            'model'           => 'Company',
            'record_id'       => $impersonation->company_id,
            'new_values'      => [
                'super_admin_name'  => $superAdmin ? $superAdmin->name : 'Unknown',
                'super_admin_email' => $superAdmin ? $superAdmin->email : 'Unknown',
                'company_name'      => $company ? $company->name : 'Unknown',
            ],
            'ip_address'      => $request->ip(),
            'user_agent'      => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Impersonation session ended successfully.',
        ]);
    }

    /**
     * GET /api/v1/admin/impersonation/status
     * Retrieve status of current impersonated session.
     */
    public function status(Request $request): JsonResponse
    {
        $isImpersonated = $request->attributes->get('is_impersonated', false);
        $impersonatorId = $request->attributes->get('impersonator_id');

        if ($isImpersonated && $impersonatorId) {
            $impersonator = User::find($impersonatorId);
            $currentUser = $request->user();
            $company = $currentUser ? $currentUser->company : null;

            return response()->json([
                'success'           => true,
                'is_impersonated'   => true,
                'company_name'      => $company ? $company->name : 'Unknown',
                'super_admin_name'  => $impersonator ? $impersonator->name : 'Super Admin',
                'expires_at'        => $request->attributes->get('impersonation_expires_at'),
            ]);
        }

        return response()->json([
            'success'         => true,
            'is_impersonated' => false,
        ]);
    }

    /**
     * GET /api/v1/admin/impersonation/logs
     * Fetch platform-wide impersonation history logs (Super Admin only).
     */
    public function impersonationLogs(Request $request): JsonResponse
    {
        $superAdmin = $request->user();
        if (!$superAdmin || $superAdmin->role !== 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Super Admin access required.',
            ], 403);
        }

        $logs = AdminImpersonation::with(['superAdmin', 'company', 'impersonatedUser'])
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }
}

<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     * Creates company + admin user in one transaction.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            // 1. Create the company
            $company = Company::create([
                'name'                => $request->company_name,
                'type'                => $request->company_type,
                'plan'                => 'basic',        // start on basic
                'gst_no'              => $request->gst_no,
                'phone'               => $request->company_phone,
                'email'               => $request->company_email,
                'address'             => $request->address,
                'subscription_status' => 'trial',
                'trial_ends_at'       => now()->addDays(14), // 14-day free trial
            ]);

            // 2. Create the admin user for this company
            $user = User::create([
                'company_id' => $company->id,
                'name'       => $request->name,
                'email'      => $request->email,
                'password'   => Hash::make($request->password),
                'role'       => 'admin',
                'phone'      => $request->phone,
                'status'     => 'active',
            ]);

            DB::commit();

            // 3. Issue Sanctum token
            $token = $user->createToken('trakvo-auth-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Registration successful! Your 14-day trial has started.',
                'token'   => $token,
                'user'    => $this->userPayload($user),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * POST /api/auth/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // 1. Find user by email
        $user = User::with('company')
                    ->where('email', $request->email)
                    ->first();

        // 2. Check credentials
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        // 3. Check if user account is active
        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Contact support.',
            ], 403);
        }

        // 4. Check company subscription (skip for super_admin)
        if ($user->role !== 'super_admin') {
            $company = $user->company;

            if ($company->subscription_status === 'expired') {
                return response()->json([
                    'success' => false,
                    'message' => 'Your subscription has expired. Please renew to continue.',
                    'code'    => 'SUBSCRIPTION_EXPIRED',
                ], 403);
            }

            // Check if trial has ended
            if ($company->subscription_status === 'trial'
                && $company->trial_ends_at?->isPast()) {
                // Auto-update status
                $company->update(['subscription_status' => 'expired']);

                return response()->json([
                    'success' => false,
                    'message' => 'Your free trial has ended. Please subscribe to continue.',
                    'code'    => 'TRIAL_EXPIRED',
                ], 403);
            }
        }

        // 5. Revoke old tokens, update last login, and create fresh one
        $user->tokens()->delete();
        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('trakvo-auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'token'   => $token,
            'user'    => $this->userPayload($user),
        ]);
    }

    /**
     * POST /api/auth/logout
     * Requires: Authorization: Bearer {token}
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke only the current token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * GET /api/auth/me
     * Returns current logged-in user info.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user'    => $this->userPayload($request->user()->load('company')),
        ]);
    }

    /**
     * POST /api/auth/refresh
     * Revokes all tokens and issues a fresh one.
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $token = $user->createToken('trakvo-auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'token'   => $token,
        ]);
    }

    // -------------------------------------------------------
    // Private helper — build the user payload for responses
    // -------------------------------------------------------
    private function userPayload(User $user): array
    {
        return [
            'id'          => $user->id,
            'name'        => $user->name,
            'email'       => $user->email,
            'phone'       => $user->phone,
            'role'        => $user->role,
            'permissions' => $user->role === 'staff' 
                                ? $user->permissions()->pluck('name')->toArray() 
                                : ['*'],
            'company'     => $user->company ? [
                'id'                  => $user->company->id,
                'name'                => $user->company->name,
                'type'                => $user->company->type,
                'plan'                => $user->company->plan,
                'subscription_status' => $user->company->subscription_status,
                'trial_ends_at'       => $user->company->trial_ends_at,
                'allowed_modules'     => $user->company->allowed_modules,
                'logo'                => $user->company->logo
                                            ? asset('storage/'.$user->company->logo)
                                            : null,
            ] : null,
        ];
    }
}
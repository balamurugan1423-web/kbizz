<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    /**
     * Display a listing of the company's staff members.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAction($request->user());

        $staff = User::where('company_id', $request->user()->company_id)
                     ->where('id', '!=', $request->user()->id)
                     ->with('permissions')
                     ->get();

        return response()->json([
            'success' => true,
            'data'    => $staff,
        ]);
    }

    /**
     * Store a newly created staff member.
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorizeAction($request->user());

        $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => [
                'required',
                'email',
                Rule::unique('users', 'email'),
            ],
            'phone'    => 'required|digits:10',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,staff',
        ]);

        $staff = User::create([
            'company_id' => $request->user()->company_id,
            'name'       => $request->name,
            'email'      => $request->email,
            'phone'      => $request->phone,
            'password'   => Hash::make($request->password),
            'role'       => $request->role,
            'status'     => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff member created successfully.',
            'data'    => $staff,
        ], 201);
    }

    /**
     * Update the specified staff member.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $this->authorizeAction($request->user());

        $staff = User::where('company_id', $request->user()->company_id)
                     ->where('id', $id)
                     ->firstOrFail();

        $request->validate([
            'name'   => 'required|string|max:100',
            'email'  => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($staff->id),
            ],
            'phone'  => 'required|digits:10',
            'role'   => 'required|in:admin,staff',
            'status' => 'required|in:active,inactive',
        ]);

        $staff->update([
            'name'   => $request->name,
            'email'  => $request->email,
            'phone'  => $request->phone,
            'role'   => $request->role,
            'status' => $request->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff details updated successfully.',
            'data'    => $staff,
        ]);
    }

    /**
     * Remove the specified staff member.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->authorizeAction($request->user());

        $staff = User::where('company_id', $request->user()->company_id)
                     ->where('id', $id)
                     ->firstOrFail();

        $staff->delete();

        return response()->json([
            'success' => true,
            'message' => 'Staff member deleted successfully.',
        ]);
    }

    /**
     * Get all available system permissions.
     */
    public function getPermissions(Request $request): JsonResponse
    {
        $this->authorizeAction($request->user());

        $permissions = Permission::all();

        return response()->json([
            'success' => true,
            'data'    => $permissions,
        ]);
    }

    /**
     * Sync permissions for a staff member.
     */
    public function updatePermissions(Request $request, int $id): JsonResponse
    {
        $this->authorizeAction($request->user());

        $staff = User::where('company_id', $request->user()->company_id)
                     ->where('id', $id)
                     ->firstOrFail();

        $request->validate([
            'permissions'   => 'required|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        DB::transaction(function () use ($staff, $request) {
            $staff->permissions()->sync($request->permissions);
        });

        return response()->json([
            'success' => true,
            'message' => 'Permissions updated successfully.',
        ]);
    }

    /**
     * Ensure only admin users can access staff settings.
     */
    private function authorizeAction(User $user): void
    {
        if ($user->role !== 'admin' && $user->role !== 'super_admin') {
            abort(response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only admins can manage staff.',
            ], 403));
        }
    }
}

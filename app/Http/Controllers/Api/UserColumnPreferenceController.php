<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserColumnPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserColumnPreferenceController extends Controller
{
    /**
     * Get user column preferences for a specific module.
     */
    public function show(Request $request): JsonResponse
    {
        $module = $request->query('module');
        if (!$module) {
            return response()->json([
                'success' => false,
                'message' => 'Module parameter is required.',
            ], 400);
        }

        $userId = $request->user()->id;

        // Since BelongsToTenant scope is applied automatically,
        // it filters by company_id.
        $preference = UserColumnPreference::where('user_id', $userId)
            ->where('module', $module)
            ->first();

        return response()->json([
            'success' => true,
            'data'    => $preference ? $preference->columns_json : null,
        ]);
    }

    /**
     * Save or update user column preferences for a specific module.
     */
    public function update(Request $request): JsonResponse
    {
        $module = $request->query('module') ?: $request->input('module');
        if (!$module) {
            return response()->json([
                'success' => false,
                'message' => 'Module parameter is required.',
            ], 400);
        }

        $request->validate([
            'columns' => 'required|array',
        ]);

        $userId = $request->user()->id;
        $companyId = $request->user()->company_id;

        $preference = UserColumnPreference::updateOrCreate(
            [
                'user_id' => $userId,
                'module'  => $module,
            ],
            [
                'company_id'   => $companyId,
                'columns_json' => $request->input('columns'),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Column preferences updated successfully.',
            'data'    => $preference->columns_json,
        ]);
    }
}

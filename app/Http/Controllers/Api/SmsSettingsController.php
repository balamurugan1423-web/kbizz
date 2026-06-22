<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsSettingsController extends Controller
{
    protected $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    /**
     * Get the company's SMS configurations.
     */
    public function getSettings(Request $request): JsonResponse
    {
        $company = $request->user()->company;

        return response()->json([
            'success' => true,
            'data'    => [
                'sms_enabled'      => (bool) $company->sms_enabled,
                'msg91_auth_key'   => $company->msg91_auth_key,
                'msg91_sender_id'  => $company->msg91_sender_id,
            ],
        ]);
    }

    /**
     * Update the company's SMS configurations.
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'sms_enabled'     => 'required|boolean',
            'msg91_auth_key'  => 'nullable|string|max:255',
            'msg91_sender_id' => 'nullable|string|max:10',
        ]);

        $company = $request->user()->company;
        $company->update($request->only(['sms_enabled', 'msg91_auth_key', 'msg91_sender_id']));

        return response()->json([
            'success' => true,
            'message' => 'SMS configurations updated successfully.',
            'data'    => [
                'sms_enabled'      => (bool) $company->sms_enabled,
                'msg91_auth_key'   => $company->msg91_auth_key,
                'msg91_sender_id'  => $company->msg91_sender_id,
            ],
        ]);
    }

    /**
     * Get paginated SMS logs for the company.
     */
    public function getLogs(Request $request): JsonResponse
    {
        $query = SmsLog::query()->with('user');

        // Optional search filters
        if ($request->filled('recipient')) {
            $query->where('recipient', 'like', '%' . $request->input('recipient') . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $logs = $query->latest('created_at')->latest('id')->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    /**
     * Send a test SMS to check integration.
     */
    public function sendTestSms(Request $request): JsonResponse
    {
        $request->validate([
            'recipient' => 'required|string|max:20',
            'message'   => 'required|string|max:500',
        ]);

        $company = $request->user()->company;

        // Temporarily override company sms_enabled configuration in memory to send test SMS
        $tempEnabled = $company->sms_enabled;
        $company->sms_enabled = true;

        $result = $this->smsService->sendSms($request->recipient, $request->message, $company);

        // Restore original state in memory
        $company->sms_enabled = $tempEnabled;

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Test SMS dispatched successfully.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'],
        ], 400);
    }
}

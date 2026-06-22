<?php

namespace App\Services;

use App\Models\SmsLog;
use App\Models\Company;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Send an SMS using MSG91 API (or simulation sandbox mode).
     *
     * @param string $recipient
     * @param string $message
     * @param Company|null $company
     * @return array [success => bool, message => string]
     */
    public function sendSms(string $recipient, string $message, Company $company = null): array
    {
        // Fallback to active user's company if none supplied
        if (!$company && auth()->check()) {
            $company = auth()->user()->company;
        }

        if (!$company) {
            return [
                'success' => false,
                'message' => 'No company context available for sending SMS.'
            ];
        }

        // Check if SMS sending is enabled for this company
        if (!$company->sms_enabled) {
            return [
                'success' => false,
                'message' => 'SMS sending is disabled for this company.'
            ];
        }

        $authKey = $company->msg91_auth_key;
        $senderId = $company->msg91_sender_id ?: 'KBIZZS';
        
        // Clean phone number: remove non-numeric characters
        $cleanPhone = preg_replace('/[^0-9]/', '', $recipient);
        // Ensure standard length (e.g. prefix 91 if it's 10 digits and doesn't start with 91)
        if (strlen($cleanPhone) === 10) {
            $cleanPhone = '91' . $cleanPhone;
        }

        $userId = auth()->id();
        
        // Check if sandbox / mock mode is active
        if (empty($authKey) || $authKey === 'mock_key' || $authKey === 'rzp_test_mock') {
            // Log in database
            SmsLog::create([
                'company_id' => $company->id,
                'user_id' => $userId,
                'recipient' => $cleanPhone,
                'type' => 'sms',
                'message' => $message,
                'status' => 'sent',
                'gateway_response' => 'SIMULATED_SUCCESS: MSG91 Mock Mode Active'
            ]);

            return [
                'success' => true,
                'message' => 'SMS sent successfully (Mock Mode).'
            ];
        }

        try {
            // Dispatches MSG91 Flow/SMS JSON payload
            $response = Http::withHeaders([
                'authkey' => $authKey,
                'accept' => 'application/json',
                'content-type' => 'application/json'
            ])->post('https://control.msg91.com/api/v5/flow/', [
                'template_id' => 'default_template_id',
                'sender' => $senderId,
                'short_url' => '1',
                'recipients' => [
                    [
                        'mobiles' => $cleanPhone,
                        'message' => $message
                    ]
                ]
            ]);

            if ($response->failed()) {
                $responseBody = $response->body();
                SmsLog::create([
                    'company_id' => $company->id,
                    'user_id' => $userId,
                    'recipient' => $cleanPhone,
                    'type' => 'sms',
                    'message' => $message,
                    'status' => 'failed',
                    'gateway_response' => $responseBody
                ]);

                return [
                    'success' => false,
                    'message' => 'MSG91 API request failed: ' . $responseBody
                ];
            }

            $responseBody = $response->body();
            SmsLog::create([
                'company_id' => $company->id,
                'user_id' => $userId,
                'recipient' => $cleanPhone,
                'type' => 'sms',
                'message' => $message,
                'status' => 'sent',
                'gateway_response' => $responseBody
            ]);

            return [
                'success' => true,
                'message' => 'SMS sent successfully.'
            ];

        } catch (\Exception $e) {
            Log::error('SMS sending error: ' . $e->getMessage());
            SmsLog::create([
                'company_id' => $company->id,
                'user_id' => $userId,
                'recipient' => $cleanPhone,
                'type' => 'sms',
                'message' => $message,
                'status' => 'failed',
                'gateway_response' => 'EXCEPTION: ' . $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'An exception occurred while sending SMS: ' . $e->getMessage()
            ];
        }
    }
}

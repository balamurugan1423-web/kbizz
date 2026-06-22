<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    /**
     * Retrieve the current company's subscription status and history.
     */
    public function currentSubscription(Request $request): JsonResponse
    {
        $company = $request->user()->company;

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company context not found.',
            ], 404);
        }

        $subscriptions = Subscription::latest()->get();
        $payments = SubscriptionPayment::latest()->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'plan'                => $company->plan,
                'subscription_status' => $company->subscription_status,
                'trial_ends_at'       => $company->trial_ends_at,
                'subscriptions'       => $subscriptions,
                'payments'            => $payments,
            ],
        ]);
    }

    /**
     * Create a Razorpay order or simulated order for paid plan subscriptions.
     */
    public function createOrder(Request $request): JsonResponse
    {
        $request->validate([
            'plan' => 'required|in:basic,standard,premium',
        ]);

        $companyId = $request->user()->company_id;
        $plan = $request->plan;

        // Pricing in INR (paise conversion)
        $prices = [
            'basic'    => 199.00,
            'standard' => 499.00,
            'premium'  => 999.00,
        ];

        $amount = $prices[$plan];
        $amountInPaise = (int) ($amount * 100);

        $keyId = config('services.razorpay.key_id');
        $keySecret = config('services.razorpay.key_secret');

        // Check if we are running in simulated/mock mode
        if ($keyId === 'rzp_test_mock' || empty($keySecret)) {
            $mockOrderId = 'order_mock_' . uniqid();

            // Save pending payment record locally
            $payment = SubscriptionPayment::create([
                'company_id'        => $companyId,
                'razorpay_order_id' => $mockOrderId,
                'amount'            => $amount,
                'plan'              => $plan,
                'status'            => 'pending',
            ]);

            return response()->json([
                'success'           => true,
                'is_mock'           => true,
                'key_id'            => 'rzp_test_mock',
                'amount'            => $amountInPaise,
                'currency'          => 'INR',
                'razorpay_order_id' => $mockOrderId,
                'plan'              => $plan,
            ]);
        }

        try {
            // Call Razorpay API to generate order
            $response = Http::withBasicAuth($keyId, $keySecret)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount'   => $amountInPaise,
                    'currency' => 'INR',
                    'receipt'  => 'rcpt_' . uniqid() . '_' . $companyId,
                ]);

            if ($response->failed()) {
                Log::error('Razorpay Order Creation Failed: ' . $response->body());
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to initialize payment gateway order.',
                ], 500);
            }

            $orderData = $response->json();
            $orderId = $orderData['id'];

            // Save pending payment record
            SubscriptionPayment::create([
                'company_id'        => $companyId,
                'razorpay_order_id' => $orderId,
                'amount'            => $amount,
                'plan'              => $plan,
                'status'            => 'pending',
            ]);

            return response()->json([
                'success'           => true,
                'is_mock'           => false,
                'key_id'            => $keyId,
                'amount'            => $amountInPaise,
                'currency'          => 'INR',
                'razorpay_order_id' => $orderId,
                'plan'              => $plan,
            ]);

        } catch (\Exception $e) {
            Log::error('Subscription Order Exception: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong while communicating with payment gateway.',
            ], 500);
        }
    }

    /**
     * Verify payment status signature and upgrade tenant plan access.
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $request->validate([
            'razorpay_order_id'   => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature'  => 'nullable|string',
        ]);

        $orderId = $request->razorpay_order_id;
        $paymentId = $request->razorpay_payment_id;
        $signature = $request->razorpay_signature;

        $keyId = config('services.razorpay.key_id');
        $keySecret = config('services.razorpay.key_secret');

        $isMock = str_starts_with($orderId, 'order_mock_') || $keyId === 'rzp_test_mock' || empty($keySecret);

        // Verification check
        if (!$isMock) {
            $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
            if ($expectedSignature !== $signature) {
                // Mark signature check failure in payment history
                $payment = SubscriptionPayment::where('razorpay_order_id', $orderId)->first();
                if ($payment) {
                    $payment->update(['status' => 'failed']);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid payment signature. Verification failed.',
                ], 400);
            }
        }

        DB::beginTransaction();
        try {
            // Find payment record
            $payment = SubscriptionPayment::where('razorpay_order_id', $orderId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status === 'paid') {
                DB::rollBack();
                return response()->json([
                    'success' => true,
                    'message' => 'Payment already verified.',
                ]);
            }

            // Update payment history logs
            $payment->update([
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => $signature,
                'status'              => 'paid',
            ]);

            // Create subscription record
            Subscription::create([
                'company_id' => $payment->company_id,
                'plan'       => $payment->plan,
                'start_date' => now()->toDateString(),
                'end_date'   => now()->addDays(30)->toDateString(),
                'amount'     => $payment->amount,
                'payment_id' => $paymentId,
                'status'     => 'active',
            ]);

            // Upgrade Company access
            $company = Company::findOrFail($payment->company_id);
            $company->update([
                'plan'                => $payment->plan,
                'subscription_status' => 'active',
                'trial_ends_at'       => null,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Subscription active. Company upgraded to ' . ucfirst($payment->plan) . ' plan.',
                'data'    => $company,
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Associated payment order record not found.',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Verification Transaction Exception: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to activate subscription. Transaction rolled back.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}

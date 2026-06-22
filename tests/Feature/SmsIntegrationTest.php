<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SmsLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SmsIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA;
    protected $companyB;
    protected $userA;
    protected $userB;
    protected $customerA;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Company A
        $this->companyA = Company::create([
            'name'                => 'Company A',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '1111111111',
            'email'               => 'companyA@test.com',
            'subscription_status' => 'active',
            'sms_enabled'         => true,
            'msg91_auth_key'      => 'mock_key',
            'msg91_sender_id'     => 'KBIZZA',
        ]);

        // Create User A (Admin)
        $this->userA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'User A',
            'email'      => 'userA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '1111111112',
            'status'     => 'active',
        ]);

        // Create Customer for Company A
        $this->customerA = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Customer A',
            'phone'      => '9999999991',
        ]);

        // Create Company B
        $this->companyB = Company::create([
            'name'                => 'Company B',
            'type'                => 'grocery',
            'plan'                => 'basic',
            'phone'               => '2222222222',
            'email'               => 'companyB@test.com',
            'subscription_status' => 'active',
            'sms_enabled'         => false,
        ]);

        // Create User B (Admin)
        $this->userB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'User B',
            'email'      => 'userB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '2222222223',
            'status'     => 'active',
        ]);
    }

    /**
     * Test getting and updating SMS configurations.
     */
    public function test_sms_settings_endpoints()
    {
        $this->actingAs($this->userA, 'sanctum');

        // Get Settings
        $response = $this->getJson('/api/settings/sms');
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'sms_enabled' => true,
                         'msg91_auth_key' => 'mock_key',
                         'msg91_sender_id' => 'KBIZZA',
                     ]
                 ]);

        // Update Settings
        $response = $this->postJson('/api/settings/sms', [
            'sms_enabled' => false,
            'msg91_auth_key' => 'new_mock_key',
            'msg91_sender_id' => 'KBIZZN',
        ]);
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'SMS configurations updated successfully.',
                 ]);

        $this->companyA->refresh();
        $this->assertFalse((bool) $this->companyA->sms_enabled);
        $this->assertEquals('new_mock_key', $this->companyA->msg91_auth_key);
        $this->assertEquals('KBIZZN', $this->companyA->msg91_sender_id);
    }

    /**
     * Test sending test SMS via mock gateway.
     */
    public function test_sms_send_test_dispatches_successfully()
    {
        $this->actingAs($this->userA, 'sanctum');

        $response = $this->postJson('/api/settings/sms/test', [
            'recipient' => '9876543210',
            'message' => 'Hello from integration test!',
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Test SMS dispatched successfully.'
                 ]);

        // Check if SMS log was created in DB
        $log = SmsLog::where('recipient', '919876543210')->first();
        $this->assertNotNull($log);
        $this->assertEquals('Hello from integration test!', $log->message);
        $this->assertEquals('sent', $log->status);
        $this->assertEquals($this->companyA->id, $log->company_id);
    }

    /**
     * Test that creating an Invoice triggers an SMS log.
     */
    public function test_invoice_creation_triggers_sms()
    {
        $this->actingAs($this->userA, 'sanctum');

        // Create a product
        $product = \App\Models\Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Test Product',
            'sku' => 'TESTPROD',
            'sale_price' => 100,
            'purchase_price' => 70,
            'stock_quantity' => 10,
        ]);

        $invoiceData = [
            'customer_id' => $this->customerA->id,
            'invoice_no' => 'INV-2026-TEST',
            'date' => '2026-06-11',
            'due_date' => '2026-06-18',
            'discount' => 10,
            'status' => 'sent',
            'notes' => 'Invoice note',
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Test Product line',
                    'quantity' => 2,
                    'unit_price' => 100,
                    'gst_rate' => 18,
                ]
            ]
        ];

        // Send request to create invoice
        $response = $this->postJson('/api/invoices', $invoiceData);
        $response->assertStatus(201);

        // Verify that SMS Log was created automatically
        $log = SmsLog::where('company_id', $this->companyA->id)
                     ->where('recipient', '919999999991')
                     ->first();
        
        $this->assertNotNull($log);
        $this->assertStringContainsString('INV-2026-TEST', $log->message);
        $this->assertStringContainsString('Company A', $log->message);
    }

    /**
     * Test that logging a Payment triggers an SMS log.
     */
    public function test_payment_creation_triggers_sms()
    {
        $this->actingAs($this->userA, 'sanctum');

        // Create an Invoice
        $invoice = Invoice::create([
            'company_id' => $this->companyA->id,
            'customer_id' => $this->customerA->id,
            'invoice_no' => 'INV-PAY-TEST',
            'date' => '2026-06-11',
            'due_date' => '2026-06-18',
            'subtotal' => 200,
            'gst_amount' => 36,
            'discount' => 0,
            'total' => 236,
            'paid_amount' => 0,
            'status' => 'sent',
        ]);

        // Record a Payment
        $response = $this->postJson('/api/payments', [
            'invoice_id' => $invoice->id,
            'amount' => 100,
            'payment_date' => '2026-06-11',
            'method' => 'cash',
            'reference_no' => 'REF-1234',
        ]);
        $response->assertStatus(201);

        // Verify SMS log
        $log = SmsLog::where('company_id', $this->companyA->id)
                     ->where('recipient', '919999999991')
                     ->latest('id')
                     ->first();
        
        $this->assertNotNull($log);
        $this->assertStringContainsString('INV-PAY-TEST', $log->message);
        $this->assertStringContainsString('100.00', $log->message);
    }

    /**
     * Test tenant logs scoping and isolation.
     */
    public function test_sms_logs_tenant_isolation()
    {
        // Log an SMS for Company A
        SmsLog::create([
            'company_id' => $this->companyA->id,
            'user_id' => $this->userA->id,
            'recipient' => '919999999991',
            'type' => 'sms',
            'message' => 'Company A message',
            'status' => 'sent',
        ]);

        // Log an SMS for Company B
        SmsLog::create([
            'company_id' => $this->companyB->id,
            'user_id' => $this->userB->id,
            'recipient' => '918888888888',
            'type' => 'sms',
            'message' => 'Company B message',
            'status' => 'sent',
        ]);

        // Access as User A
        $this->actingAs($this->userA, 'sanctum');
        $response = $this->getJson('/api/settings/sms/logs');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data.data'));
        $this->assertEquals('Company A message', $response->json('data.data.0.message'));

        // Access as User B
        $this->actingAs($this->userB, 'sanctum');
        $response = $this->getJson('/api/settings/sms/logs');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data.data'));
        $this->assertEquals('Company B message', $response->json('data.data.0.message'));
    }
}

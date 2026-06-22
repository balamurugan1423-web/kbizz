<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\DailyFinanceLoan;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
use Carbon\Carbon;

class DailyFinanceTest extends TestCase
{
    use DatabaseTransactions;

    protected $company;
    protected $user;
    protected $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Company
        $this->company = Company::create([
            'name'                => 'Sri Murugan Gold Finance',
            'type'                => 'gold_loan',
            'plan'                => 'premium',
            'phone'               => '9876543210',
            'email'               => 'dailyfinancecompany@test.com',
            'subscription_status' => 'active',
        ]);

        // Create Admin User
        $this->user = User::create([
            'company_id' => $this->company->id,
            'name'       => 'Demo Admin',
            'email'      => 'dailyfinanceuser@test.com',
            'password'   => bcrypt('Demo@123'),
            'role'       => 'admin',
            'phone'      => '9876543210',
            'status'     => 'active',
        ]);

        // Create Customer
        $this->customer = Customer::create([
            'company_id'                  => $this->company->id,
            'name'                        => 'Ramesh Kumar',
            'phone'                       => '9876543211',
            'daily_finance_interest_rate' => 2.00,
        ]);
    }

    /**
     * Test morning daily loan creation API.
     */
    public function test_morning_loan_creation_and_activity_log()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/daily-finance/loans', [
                'customer_id'           => $this->customer->id,
                'principal_amount'      => 10000.00,
                'interest_rate_percent' => 2.00,
            ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        
        $loan = DailyFinanceLoan::first();
        $this->assertNotNull($loan);
        $this->assertEquals(10000.00, $loan->principal_amount);
        $this->assertEquals(2.00, $loan->interest_rate_percent);
        $this->assertEquals('pending', $loan->status);
        $this->assertEquals($this->company->id, $loan->company_id);

        // Verify activity logs created
        $audit = AuditLog::where('model', 'DailyFinanceLoan')
            ->where('record_id', $loan->id)
            ->where('action', 'created')
            ->first();

        $this->assertNotNull($audit);
        $this->assertEquals($this->user->id, $audit->user_id);
    }

    /**
     * Test evening payment collection calculations API.
     */
    public function test_evening_payment_collection_calculations()
    {
        // Setup loan manually
        $loan = DailyFinanceLoan::create([
            'company_id'            => $this->company->id,
            'customer_id'           => $this->customer->id,
            'loan_no'               => 'DF-20260612-001',
            'loan_date'             => Carbon::today(),
            'principal_amount'      => 10000.00,
            'interest_rate_percent' => 2.00,
            'status'                => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/daily-finance/loans/{$loan->id}/collect");

        $response->assertStatus(200);
        
        $loan->refresh();
        $this->assertEquals('collected', $loan->status);
        
        // Check calculations:
        // interest_amount = 10000 * 0.02 = 200
        $this->assertEquals(200.00, $loan->interest_amount);
        // gst_amount = 200 * 0.18 = 36
        $this->assertEquals(36.00, $loan->gst_amount);
        // total_collectable = 10000 + 200 + 36 = 10236
        $this->assertEquals(10236.00, $loan->total_collectable);
        $this->assertNotNull($loan->collected_at);
    }

    /**
     * Test PDF generation endpoints return correct HTTP response stream.
     */
    public function test_pdf_generation_endpoints()
    {
        $loan = DailyFinanceLoan::create([
            'company_id'            => $this->company->id,
            'customer_id'           => $this->customer->id,
            'loan_no'               => 'DF-20260612-001',
            'loan_date'             => Carbon::today(),
            'principal_amount'      => 10000.00,
            'interest_rate_percent' => 2.00,
            'interest_amount'       => 200.00,
            'gst_rate'              => 18.00,
            'gst_amount'            => 36.00,
            'total_collectable'     => 10236.00,
            'status'                => 'collected',
            'collected_at'          => Carbon::now(),
        ]);

        // 1. Disbursement Receipt PDF
        $responseReceipt = $this->actingAs($this->user)
            ->get("/api/daily-finance/loans/{$loan->id}/disbursement-pdf");
        $responseReceipt->assertStatus(200);
        $responseReceipt->assertHeader('content-type', 'application/pdf');

        // 2. GST Tax Invoice PDF
        $responseInvoice = $this->actingAs($this->user)
            ->get("/api/daily-finance/loans/{$loan->id}/invoice-pdf");
        $responseInvoice->assertStatus(200);
        $responseInvoice->assertHeader('content-type', 'application/pdf');
    }
}

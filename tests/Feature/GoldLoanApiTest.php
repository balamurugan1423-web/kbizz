<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\GoldLoan;
use App\Models\GoldLoanPayment;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GoldLoanApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA; // Premium Plan
    protected $companyB; // Basic Plan
    protected $adminA;
    protected $adminB;
    protected $staffA;
    
    protected $customerA;
    protected $customerB;
    
    protected $readPerm;
    protected $createPerm;
    protected $updatePerm;
    protected $deletePerm;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create Premium Company A
        $this->companyA = Company::create([
            'name'                => 'Sri Gold Madurai',
            'type'                => 'gold_loan',
            'plan'                => 'premium',
            'phone'               => '9876540001',
            'email'               => 'premiumA@test.com',
            'subscription_status' => 'active',
        ]);

        // 2. Create Basic Company B
        $this->companyB = Company::create([
            'name'                => 'Grocery Store B',
            'type'                => 'grocery',
            'plan'                => 'basic',
            'phone'               => '9876540002',
            'email'               => 'basicB@test.com',
            'subscription_status' => 'active',
        ]);

        // 3. Setup Admins
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Owner Premium',
            'email'      => 'ownerA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9876540003',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Owner Basic',
            'email'      => 'ownerB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9876540004',
            'status'     => 'active',
        ]);

        // 4. Setup Staff in Premium
        $this->staffA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Staff Premium',
            'email'      => 'staffA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'staff',
            'phone'      => '9876540005',
            'status'     => 'active',
        ]);

        // 5. Setup Customers
        $this->customerA = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Customer Madurai A',
            'phone'      => '9876540006',
            'email'      => 'custA@test.com',
        ]);

        $this->customerB = Customer::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Customer Madurai B',
            'phone'      => '9876540007',
            'email'      => 'custB@test.com',
        ]);

        // 6. Setup Gold Loan Permissions
        $this->readPerm   = Permission::firstOrCreate(['name' => 'gold_loans.read'],   ['display_name' => 'Read Loans', 'module' => 'gold_loans']);
        $this->createPerm = Permission::firstOrCreate(['name' => 'gold_loans.create'], ['display_name' => 'Create Loan', 'module' => 'gold_loans']);
        $this->updatePerm = Permission::firstOrCreate(['name' => 'gold_loans.update'], ['display_name' => 'Update Loan', 'module' => 'gold_loans']);
        $this->deletePerm = Permission::firstOrCreate(['name' => 'gold_loans.delete'], ['display_name' => 'Delete Loan', 'module' => 'gold_loans']);
    }

    /**
     * Test basic tier plan blocks access to gold loan endpoints.
     */
    public function test_basic_plan_tier_gets_blocked()
    {
        $response = $this->actingAs($this->adminB)
                         ->getJson('/api/gold-loans');

        $response->assertStatus(403)
                 ->assertJsonPath('success', false)
                 ->assertJsonFragment(['message' => 'Gold Loan management is restricted to premium plan subscriptions.']);
    }

    /**
     * Test premium admin can CRUD gold loans and appraisals.
     */
    public function test_premium_admin_crud_gold_loan()
    {
        // 1. Create a Gold Loan
        $payload = [
            'customer_id'           => $this->customerA->id,
            'gold_type'             => 'jewel',
            'gold_weight'           => 10.5,
            'gold_purity'           => '22K',
            'gold_rate_per_gram'    => 5000,
            'loan_amount'           => 30000, // Appraised value = 52500, Max LTV = 44625. 30000 is safe.
            'interest_rate_monthly' => 1.5,
            'pledge_date'           => '2026-06-01',
            'due_date'              => '2027-06-01',
            'items'                 => [
                ['item_name' => 'Gold Chain', 'weight' => 6.5, 'purity' => '22K', 'description' => 'Heavy links'],
                ['item_name' => 'Gold Ring',  'weight' => 4.0, 'purity' => '22K', 'description' => 'Plain band'],
            ]
        ];

        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/gold-loans', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['loan_no', 'gold_value']]);

        $loanId = $response->json('data.id');
        $this->assertDatabaseHas('gold_loans', ['id' => $loanId, 'loan_amount' => 30000]);
        $this->assertDatabaseHas('gold_items', ['loan_id' => $loanId, 'item_name' => 'Gold Chain']);

        // 2. Read index and show
        $indexResponse = $this->actingAs($this->adminA)
                              ->getJson('/api/gold-loans');
        $indexResponse->assertStatus(200);

        $showResponse = $this->actingAs($this->adminA)
                             ->getJson("/api/gold-loans/{$loanId}");
        $showResponse->assertStatus(200)
                     ->assertJsonPath('data.gold_weight', '10.500');

        // 3. Delete should work for active loan
        $deleteResponse = $this->actingAs($this->adminA)
                               ->deleteJson("/api/gold-loans/{$loanId}");
        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('gold_loans', ['id' => $loanId]);
    }

    /**
     * Test LTV Check safety mechanism.
     */
    public function test_ltv_safety_mechanism()
    {
        // Appraised Value = 10g * $5000 = $50000. 85% LTV = $42500.
        // Trying to borrow $43000 should get rejected.
        $payload = [
            'customer_id'           => $this->customerA->id,
            'gold_type'             => 'jewel',
            'gold_weight'           => 10.0,
            'gold_purity'           => '22K',
            'gold_rate_per_gram'    => 5000,
            'loan_amount'           => 43000, // Exceeds LTV limit
            'interest_rate_monthly' => 1.5,
            'pledge_date'           => '2026-06-01',
            'due_date'              => '2027-06-01',
            'items'                 => [
                ['item_name' => 'Necklace', 'weight' => 10.0, 'purity' => '22K'],
            ]
        ];

        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/gold-loans', $payload);

        $response->assertStatus(422)
                 ->assertJsonPath('success', false)
                 ->assertJsonFragment(['message' => 'Requested loan amount exceeds the maximum allowed 85% LTV appraised value.']);
    }

    /**
     * Test payments and auto close status.
     */
    public function test_payments_auto_closes_loan()
    {
        // 1. Create Loan
        $loan = GoldLoan::create([
            'company_id'            => $this->companyA->id,
            'customer_id'           => $this->customerA->id,
            'loan_no'               => 'GL-2026-MOCK',
            'gold_type'             => 'coin',
            'gold_weight'           => 8.000,
            'gold_purity'           => '24K',
            'gold_rate_per_gram'    => 6000,
            'gold_value'            => 48000,
            'loan_amount'           => 35000,
            'interest_rate_monthly' => 1.0,
            'pledge_date'           => '2026-06-01',
            'due_date'              => '2027-06-01',
            'status'                => 'active',
        ]);

        // 2. Make partial payment
        $response1 = $this->actingAs($this->adminA)
                          ->postJson("/api/gold-loans/{$loan->id}/payment", [
                              'payment_date'     => '2026-07-01',
                              'principal_amount' => 15000,
                              'interest_amount'  => 350,
                              'payment_method'   => 'upi',
                          ]);
        $response1->assertStatus(201);
        $this->assertEquals('active', $loan->fresh()->status);

        // 3. Make settling payment
        $response2 = $this->actingAs($this->adminA)
                          ->postJson("/api/gold-loans/{$loan->id}/payment", [
                              'payment_date'     => '2026-08-01',
                              'principal_amount' => 20000, // 15000 + 20000 = 35000 (repaid)
                              'interest_amount'  => 350,
                              'payment_method'   => 'cash',
                          ]);
        $response2->assertStatus(201);
        $this->assertEquals('closed', $loan->fresh()->status);
    }

    /**
     * Test asset auction.
     */
    public function test_asset_auction()
    {
        $loan = GoldLoan::create([
            'company_id'            => $this->companyA->id,
            'customer_id'           => $this->customerA->id,
            'loan_no'               => 'GL-2026-AUC',
            'gold_type'             => 'bar',
            'gold_weight'           => 50.000,
            'gold_purity'           => '24K',
            'gold_rate_per_gram'    => 6000,
            'gold_value'            => 300000,
            'loan_amount'           => 200000,
            'interest_rate_monthly' => 1.2,
            'pledge_date'           => '2025-06-01',
            'due_date'              => '2026-06-01',
            'status'                => 'active',
        ]);

        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/gold-loans/{$loan->id}/auction", [
                             'auction_date'   => '2026-06-10',
                             'auction_amount' => 240000,
                             'auction_notes'  => 'Bid winner: Muthu Merchants Corp',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('data.status', 'auctioned')
                 ->assertJsonPath('data.auction_amount', 240000);
    }

    /**
     * Test tenant isolation logic.
     */
    public function test_tenant_isolation_on_gold_loans()
    {
        // Company A Gold Loan
        $loanA = GoldLoan::create([
            'company_id'            => $this->companyA->id,
            'customer_id'           => $this->customerA->id,
            'loan_no'               => 'GL-COMP-A',
            'gold_type'             => 'coin',
            'gold_weight'           => 10.000,
            'gold_purity'           => '24K',
            'gold_rate_per_gram'    => 6000,
            'gold_value'            => 60000,
            'loan_amount'           => 40000,
            'interest_rate_monthly' => 1.5,
            'pledge_date'           => '2026-06-01',
            'due_date'              => '2027-06-01',
            'status'                => 'active',
        ]);

        // Log in with Admin B. Basic Plan Admin B should get blocked by plan tier first!
        // So let's temporarily make Company B premium to test pure tenant isolation!
        $this->companyB->update(['plan' => 'premium']);

        // Admin B tries to show Company A's loan -> should throw 404 (due to global TenantScope scoping)
        $response = $this->actingAs($this->adminB)
                         ->getJson("/api/gold-loans/{$loanA->id}");

        $response->assertStatus(404);
    }

    /**
     * Test staff RBAC permissions.
     */
    public function test_staff_rbac_on_gold_loans()
    {
        // 1. Without permission, staff is blocked
        $response1 = $this->actingAs($this->staffA)
                          ->getJson('/api/gold-loans');
        $response1->assertStatus(403);

        // 2. Attach read permission
        $this->staffA->permissions()->attach($this->readPerm);

        $response2 = $this->actingAs($this->staffA)
                          ->getJson('/api/gold-loans');
        $response2->assertStatus(200);
    }
}

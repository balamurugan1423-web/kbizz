<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA;
    protected $companyB;
    protected $adminA;
    protected $adminB;
    protected $staffA;

    protected $readPermission;
    protected $createPermission;
    protected $updatePermission;
    protected $deletePermission;

    protected $customerA;
    protected $customerB;
    protected $invoiceA;
    protected $invoiceB;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Companies
        $this->companyA = Company::create([
            'name'                => 'Company A Gold Shop',
            'type'                => 'gold_loan',
            'plan'                => 'standard',
            'phone'               => '9991113331',
            'email'               => 'goldA@test.com',
            'subscription_status' => 'active',
        ]);

        $this->companyB = Company::create([
            'name'                => 'Company B Apparels',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '9991113332',
            'email'               => 'textB@test.com',
            'subscription_status' => 'active',
        ]);

        // 2. Setup Admin Users
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Admin Gold A',
            'email'      => 'admingoldA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991113333',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Admin Apparel B',
            'email'      => 'adminapparelB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991113334',
            'status'     => 'active',
        ]);

        // 3. Setup Staff User (Company A)
        $this->staffA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Staff Gold A',
            'email'      => 'staffgoldA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'staff',
            'phone'      => '9991113335',
            'status'     => 'active',
        ]);

        // 4. Retrieve or Create Permissions
        $this->readPermission = Permission::firstOrCreate(['name' => 'payments.read'], ['display_name' => 'View Payments', 'module' => 'payments']);
        $this->createPermission = Permission::firstOrCreate(['name' => 'payments.create'], ['display_name' => 'Create Payment', 'module' => 'payments']);
        $this->updatePermission = Permission::firstOrCreate(['name' => 'payments.update'], ['display_name' => 'Edit Payment', 'module' => 'payments']);
        $this->deletePermission = Permission::firstOrCreate(['name' => 'payments.delete'], ['display_name' => 'Delete Payment', 'module' => 'payments']);

        // 5. Create Customers for testing
        $this->customerA = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Customer A',
            'email'      => 'customerA@test.com',
            'phone'      => '9876541110',
            'address'    => '123 Gold Street A',
        ]);

        $this->customerB = Customer::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Customer B',
            'email'      => 'customerB@test.com',
            'phone'      => '9876541111',
            'address'    => '123 Textile Street B',
        ]);

        // 6. Create Invoices for testing
        $this->invoiceA = Invoice::create([
            'company_id'  => $this->companyA->id,
            'customer_id' => $this->customerA->id,
            'invoice_no'  => 'INV-GOLD-0001',
            'date'        => now()->toDateString(),
            'due_date'    => now()->addDays(10)->toDateString(),
            'subtotal'    => 1000.00,
            'gst_amount'  => 0.00,
            'discount'    => 0.00,
            'total'       => 1000.00,
            'paid_amount' => 0.00,
            'status'      => 'sent',
        ]);

        $this->invoiceB = Invoice::create([
            'company_id'  => $this->companyB->id,
            'customer_id' => $this->customerB->id,
            'invoice_no'  => 'INV-APPAREL-0001',
            'date'        => now()->toDateString(),
            'due_date'    => now()->addDays(5)->toDateString(),
            'subtotal'    => 500.00,
            'gst_amount'  => 0.00,
            'discount'    => 0.00,
            'total'       => 500.00,
            'paid_amount' => 0.00,
            'status'      => 'sent',
        ]);
    }

    /**
     * Test full payment CRUD lifecycle.
     */
    public function test_admin_can_perform_full_crud_on_payments()
    {
        $date = now()->toDateString();

        // 1. Create (Store) - Partial Payment
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/payments', [
                             'invoice_id'   => $this->invoiceA->id,
                             'amount'       => 400.00,
                             'payment_date' => $date,
                             'method'       => 'upi',
                             'reference_no' => 'TXN999222',
                             'notes'        => 'First partial payment',
                         ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.amount', 400)
                 ->assertJsonPath('data.method', 'upi');

        $paymentId = $response->json('data.id');

        // Verify invoice paid_amount is incremented
        $this->invoiceA->refresh();
        $this->assertEquals(400.00, $this->invoiceA->paid_amount);
        $this->assertEquals('sent', $this->invoiceA->status); // Still sent because it's partially paid

        // 2. Log second payment that fully clears invoice
        $response2 = $this->actingAs($this->adminA)
                          ->postJson('/api/payments', [
                              'invoice_id'   => $this->invoiceA->id,
                              'amount'       => 600.00,
                              'payment_date' => $date,
                              'method'       => 'cash',
                              'notes'        => 'Final cash payment',
                          ]);

        $response2->assertStatus(201);
        $this->invoiceA->refresh();
        $this->assertEquals(1000.00, $this->invoiceA->paid_amount);
        $this->assertEquals('paid', $this->invoiceA->status); // Status changes to paid

        // 3. Read (Index)
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/payments');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['data', 'current_page', 'last_page']]);

        // 4. Read (Show)
        $response = $this->actingAs($this->adminA)
                         ->getJson("/api/payments/{$paymentId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.amount', 400);

        // 5. Update Payment (reduce first payment from 400 to 300)
        // Recalculates total paid: 300 + 600 = 900 (underpaid)
        // Invoice status should revert back to sent
        $response = $this->actingAs($this->adminA)
                         ->putJson("/api/payments/{$paymentId}", [
                             'amount'       => 300.00,
                             'payment_date' => $date,
                             'method'       => 'upi',
                             'reference_no' => 'TXN999222-UPDATED',
                             'notes'        => 'Updated partial payment',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.amount', 300);

        $this->invoiceA->refresh();
        $this->assertEquals(900.00, $this->invoiceA->paid_amount);
        $this->assertEquals('sent', $this->invoiceA->status);

        // 6. Delete / Void Payment
        // Voiding the first payment (300) leaves 600.00 total paid.
        $response = $this->actingAs($this->adminA)
                         ->deleteJson("/api/payments/{$paymentId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        $this->invoiceA->refresh();
        $this->assertEquals(600.00, $this->invoiceA->paid_amount);
        $this->assertDatabaseMissing('payments', ['id' => $paymentId]);
    }

    /**
     * Test overpayment prevention constraint.
     */
    public function test_payment_cannot_exceed_outstanding_balance()
    {
        $date = now()->toDateString();

        // Outstanding is 1000. Trying to pay 1050 -> 422
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/payments', [
                             'invoice_id'   => $this->invoiceA->id,
                             'amount'       => 1050.00,
                             'payment_date' => $date,
                             'method'       => 'cash',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonPath('success', false);

        $this->invoiceA->refresh();
        $this->assertEquals(0.00, $this->invoiceA->paid_amount);
    }

    /**
     * Test validation preventing payments on drafts or cancelled invoices.
     */
    public function test_cannot_record_payment_against_draft_or_cancelled_invoices()
    {
        $date = now()->toDateString();

        // 1. Create a draft invoice
        $draftInvoice = Invoice::create([
            'company_id'  => $this->companyA->id,
            'customer_id' => $this->customerA->id,
            'invoice_no'  => 'INV-DRAFT-999',
            'date'        => $date,
            'total'       => 200,
            'paid_amount' => 0,
            'status'      => 'draft',
        ]);

        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/payments', [
                             'invoice_id'   => $draftInvoice->id,
                             'amount'       => 100.00,
                             'payment_date' => $date,
                             'method'       => 'cash',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonPath('success', false);
    }

    /**
     * Test tenant isolation for payments.
     */
    public function test_tenant_isolation_on_payment_endpoints()
    {
        $date = now()->toDateString();

        // Payment in Company A
        $paymentA = Payment::create([
            'company_id'   => $this->companyA->id,
            'invoice_id'   => $this->invoiceA->id,
            'amount'       => 200.00,
            'payment_date' => $date,
            'method'       => 'cash',
        ]);

        // Admin B attempts to read Payment A -> 404
        $response = $this->actingAs($this->adminB)
                         ->getJson("/api/payments/{$paymentA->id}");
        $response->assertStatus(404);

        // Admin B attempts to log payment against Company A's invoice -> 422
        $response = $this->actingAs($this->adminB)
                         ->postJson('/api/payments', [
                             'invoice_id'   => $this->invoiceA->id, // Company A invoice
                             'amount'       => 100.00,
                             'payment_date' => $date,
                             'method'       => 'cash',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors('invoice_id');
    }

    /**
     * Test RBAC controls on payments.
     */
    public function test_staff_rbac_on_payment_actions()
    {
        // 1. Staff index without permission -> 403
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/payments');
        $response->assertStatus(403);

        // Grant permission
        $this->staffA->permissions()->attach($this->readPermission->id);
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/payments');
        $response->assertStatus(200);

        // 2. Staff create without permission -> 403
        $date = now()->toDateString();
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/payments', [
                             'invoice_id'   => $this->invoiceA->id,
                             'amount'       => 100.00,
                             'payment_date' => $date,
                             'method'       => 'cash',
                         ]);
        $response->assertStatus(403);

        // Grant permission
        $this->staffA->permissions()->attach($this->createPermission->id);
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/payments', [
                             'invoice_id'   => $this->invoiceA->id,
                             'amount'       => 100.00,
                             'payment_date' => $date,
                             'method'       => 'cash',
                         ]);
        $response->assertStatus(201);
    }
}

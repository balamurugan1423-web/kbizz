<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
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
    protected $productA;
    protected $productB;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Companies
        $this->companyA = Company::create([
            'name'                => 'Company A Textiles',
            'type'                => 'textile',
            'plan'                => 'standard',
            'phone'               => '9991112221',
            'email'               => 'textA@test.com',
            'subscription_status' => 'active',
        ]);

        $this->companyB = Company::create([
            'name'                => 'Company B Groceries',
            'type'                => 'grocery',
            'plan'                => 'basic',
            'phone'               => '9991112222',
            'email'               => 'grocB@test.com',
            'subscription_status' => 'active',
        ]);

        // 2. Setup Admin Users
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Admin Textile A',
            'email'      => 'admintextA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991112223',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Admin Grocery B',
            'email'      => 'admingrocB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991112224',
            'status'     => 'active',
        ]);

        // 3. Setup Staff User (Company A)
        $this->staffA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Staff Textile A',
            'email'      => 'stafftextA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'staff',
            'phone'      => '9991112225',
            'status'     => 'active',
        ]);

        // 4. Retrieve or Create Permissions
        $this->readPermission = Permission::firstOrCreate(['name' => 'invoices.read'], ['display_name' => 'View Invoices', 'module' => 'invoices']);
        $this->createPermission = Permission::firstOrCreate(['name' => 'invoices.create'], ['display_name' => 'Create Invoice', 'module' => 'invoices']);
        $this->updatePermission = Permission::firstOrCreate(['name' => 'invoices.update'], ['display_name' => 'Edit Invoice', 'module' => 'invoices']);
        $this->deletePermission = Permission::firstOrCreate(['name' => 'invoices.delete'], ['display_name' => 'Delete Invoice', 'module' => 'invoices']);

        // 5. Create Customers for testing
        $this->customerA = Customer::create([
            'company_id' => $this->companyA->id,
            'name' => 'Customer A',
            'email' => 'customerA@test.com',
            'phone' => '9876543210',
            'address' => '123 Street A',
        ]);

        $this->customerB = Customer::create([
            'company_id' => $this->companyB->id,
            'name' => 'Customer B',
            'email' => 'customerB@test.com',
            'phone' => '9876543211',
            'address' => '123 Street B',
        ]);

        // 6. Create Products for testing
        $this->productA = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Cotton Saree A',
            'unit' => 'pcs',
            'purchase_price' => 150.00,
            'sale_price' => 300.00,
            'gst_rate' => 5,
            'stock_quantity' => 100,
            'min_stock' => 5,
        ]);

        $this->productB = Product::create([
            'company_id' => $this->companyB->id,
            'name' => 'Grocery Product B',
            'unit' => 'pcs',
            'purchase_price' => 100.00,
            'sale_price' => 200.00,
            'gst_rate' => 18,
            'stock_quantity' => 50,
            'min_stock' => 2,
        ]);
    }

    /**
     * Test full invoice CRUD lifecycle.
     */
    public function test_admin_can_perform_full_crud_on_invoices()
    {
        $date = now()->toDateString();

        // 1. Create (Store)
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/invoices', [
                             'customer_id' => $this->customerA->id,
                             'invoice_no' => 'INV-2026-9999',
                             'date' => $date,
                             'due_date' => $date,
                             'discount' => 50.00,
                             'status' => 'sent',
                             'notes' => 'Test invoice note',
                             'items' => [
                                 [
                                     'product_id' => $this->productA->id,
                                     'description' => $this->productA->name,
                                     'quantity' => 10,
                                     'unit_price' => 300.00, // 3000 total subtotal
                                     'gst_rate' => 5, // 150 gst
                                 ]
                             ]
                         ]);

        // Subtotal = 10 * 300 = 3000
        // GST = 3000 * 0.05 = 150
        // Total = 3000 + 150 - 50 = 3100
        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.invoice_no', 'INV-2026-9999')
                 ->assertJsonPath('data.total', 3100);

        $invoiceId = $response->json('data.id');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'company_id' => $this->companyA->id,
            'total' => 3100,
            'status' => 'sent',
        ]);

        // Stock depletion check: 100 - 10 = 90
        $this->productA->refresh();
        $this->assertEquals(90, $this->productA->stock_quantity);

        // Stock movement check
        $this->assertDatabaseHas('stock_movements', [
            'company_id' => $this->companyA->id,
            'product_id' => $this->productA->id,
            'type' => 'out',
            'quantity' => 10,
            'reference' => 'INV-2026-9999',
        ]);

        // 2. Read (Index)
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/invoices');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['data', 'current_page', 'last_page']]);

        // 3. Read (Show)
        $response = $this->actingAs($this->adminA)
                         ->getJson("/api/invoices/{$invoiceId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.invoice_no', 'INV-2026-9999')
                 ->assertJsonStructure(['data' => ['id', 'customer', 'items']]);

        // 4. Update Invoice
        // We will update the status to paid, adjust quantity to 5 and discount to 0
        // Subtotal = 5 * 300 = 1500
        // GST = 1500 * 0.05 = 75
        // Total = 1500 + 75 - 0 = 1575
        $response = $this->actingAs($this->adminA)
                         ->putJson("/api/invoices/{$invoiceId}", [
                             'customer_id' => $this->customerA->id,
                             'invoice_no' => 'INV-2026-9999',
                             'date' => $date,
                             'due_date' => $date,
                             'discount' => 0,
                             'status' => 'paid',
                             'notes' => 'Test invoice note updated',
                             'items' => [
                                 [
                                     'product_id' => $this->productA->id,
                                     'description' => $this->productA->name,
                                     'quantity' => 5,
                                     'unit_price' => 300.00,
                                     'gst_rate' => 5,
                                 ]
                             ]
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.total', 1575)
                 ->assertJsonPath('data.paid_amount', 1575)
                 ->assertJsonPath('data.status', 'paid');

        // Check stock level restoration and re-deduction:
        // Initial was 100.
        // Update should revert the 10 decrement (goes back to 100), then apply the 5 decrement (goes to 95)
        $this->productA->refresh();
        $this->assertEquals(95, $this->productA->stock_quantity);

        // 5. Delete (Destroy)
        $response = $this->actingAs($this->adminA)
                         ->deleteJson("/api/invoices/{$invoiceId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        // Check stock restored to 100
        $this->productA->refresh();
        $this->assertEquals(100, $this->productA->stock_quantity);

        // Database checks
        $this->assertDatabaseMissing('invoices', ['id' => $invoiceId]);
        $this->assertDatabaseMissing('invoice_items', ['invoice_id' => $invoiceId]);
        $this->assertDatabaseMissing('stock_movements', ['reference' => 'INV-2026-9999']);
    }

    /**
     * Test sequential numbering generation logic.
     */
    public function test_invoice_sequential_number_generation()
    {
        $date = now()->toDateString();
        $year = date('Y', strtotime($date));

        // Create first invoice without specifying invoice_no
        $response1 = $this->actingAs($this->adminA)
                          ->postJson('/api/invoices', [
                              'customer_id' => $this->customerA->id,
                              'date' => $date,
                              'status' => 'draft',
                              'items' => [
                                  [
                                      'description' => 'Custom item 1',
                                      'quantity' => 1,
                                      'unit_price' => 100,
                                      'gst_rate' => 18,
                                  ]
                              ]
                          ]);

        $response1->assertStatus(201);
        $expectedNo1 = "INV-{$year}-0001";
        $this->assertEquals($expectedNo1, $response1->json('data.invoice_no'));

        // Create second invoice without specifying invoice_no
        $response2 = $this->actingAs($this->adminA)
                          ->postJson('/api/invoices', [
                              'customer_id' => $this->customerA->id,
                              'date' => $date,
                              'status' => 'draft',
                              'items' => [
                                  [
                                      'description' => 'Custom item 2',
                                      'quantity' => 2,
                                      'unit_price' => 50,
                                      'gst_rate' => 18,
                                  ]
                              ]
                          ]);

        $response2->assertStatus(201);
        $expectedNo2 = "INV-{$year}-0002";
        $this->assertEquals($expectedNo2, $response2->json('data.invoice_no'));
    }

    /**
     * Test stock behavior for 'draft' vs 'sent' or 'paid' status.
     */
    public function test_draft_invoice_does_not_affect_stock()
    {
        $date = now()->toDateString();

        // 1. Create a draft invoice
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/invoices', [
                             'customer_id' => $this->customerA->id,
                             'date' => $date,
                             'status' => 'draft',
                             'items' => [
                                 [
                                     'product_id' => $this->productA->id,
                                     'description' => $this->productA->name,
                                     'quantity' => 15,
                                     'unit_price' => 300,
                                     'gst_rate' => 5,
                                 ]
                             ]
                         ]);

        $response->assertStatus(201);
        $invoiceId = $response->json('data.id');

        // Stock quantity should remain 100
        $this->productA->refresh();
        $this->assertEquals(100, $this->productA->stock_quantity);

        // 2. Update status to sent -> stock should deduct
        $response = $this->actingAs($this->adminA)
                         ->putJson("/api/invoices/{$invoiceId}", [
                             'customer_id' => $this->customerA->id,
                             'invoice_no' => $response->json('data.invoice_no'),
                             'date' => $date,
                             'status' => 'sent',
                             'items' => [
                                 [
                                     'product_id' => $this->productA->id,
                                     'description' => $this->productA->name,
                                     'quantity' => 15,
                                     'unit_price' => 300,
                                     'gst_rate' => 5,
                                 ]
                             ]
                         ]);

        $response->assertStatus(200);

        // Stock should now be 85
        $this->productA->refresh();
        $this->assertEquals(85, $this->productA->stock_quantity);

        // 3. Update status to cancelled -> stock should refund
        $response = $this->actingAs($this->adminA)
                         ->putJson("/api/invoices/{$invoiceId}", [
                             'customer_id' => $this->customerA->id,
                             'invoice_no' => $response->json('data.invoice_no'),
                             'date' => $date,
                             'status' => 'cancelled',
                             'items' => [
                                 [
                                     'product_id' => $this->productA->id,
                                     'description' => $this->productA->name,
                                     'quantity' => 15,
                                     'unit_price' => 300,
                                     'gst_rate' => 5,
                                 ]
                             ]
                         ]);

        $response->assertStatus(200);

        // Stock should return to 100
        $this->productA->refresh();
        $this->assertEquals(100, $this->productA->stock_quantity);
    }

    /**
     * Test tenant isolation for invoices.
     */
    public function test_tenant_isolation_on_invoice_endpoints()
    {
        $date = now()->toDateString();

        // Invoice in Company A
        $invoiceA = Invoice::create([
            'company_id' => $this->companyA->id,
            'customer_id' => $this->customerA->id,
            'invoice_no' => 'INV-COMP-A',
            'date' => $date,
            'subtotal' => 100,
            'gst_amount' => 18,
            'discount' => 0,
            'total' => 118,
            'paid_amount' => 0,
            'status' => 'draft',
        ]);

        // Admin B attempts to view Invoice A -> 404
        $response = $this->actingAs($this->adminB)
                         ->getJson("/api/invoices/{$invoiceA->id}");
        $response->assertStatus(404);

        // Admin B attempts to delete Invoice A -> 404
        $response = $this->actingAs($this->adminB)
                         ->deleteJson("/api/invoices/{$invoiceA->id}");
        $response->assertStatus(404);

        // Admin B attempts to create invoice using Company A's customer -> 422 (does not exist in Admin B's company scoping)
        $response = $this->actingAs($this->adminB)
                         ->postJson('/api/invoices', [
                             'customer_id' => $this->customerA->id, // belongs to Company A
                             'date' => $date,
                             'status' => 'draft',
                             'items' => [
                                 [
                                     'description' => 'Item X',
                                     'quantity' => 1,
                                     'unit_price' => 100,
                                     'gst_rate' => 18,
                                 ]
                             ]
                         ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors('customer_id');

        // Admin B attempts to create invoice using Company A's product -> 422
        $response = $this->actingAs($this->adminB)
                         ->postJson('/api/invoices', [
                             'customer_id' => $this->customerB->id,
                             'date' => $date,
                             'status' => 'draft',
                             'items' => [
                                 [
                                     'product_id' => $this->productA->id, // belongs to Company A
                                     'description' => 'Item X',
                                     'quantity' => 1,
                                     'unit_price' => 100,
                                     'gst_rate' => 18,
                                 ]
                             ]
                         ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors('items.0.product_id');
    }

    /**
     * Test RBAC controls on invoice actions.
     */
    public function test_staff_rbac_on_invoice_actions()
    {
        // 1. Staff index without read permission -> 403
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/invoices');
        $response->assertStatus(403);

        // Assign read permission
        $this->staffA->permissions()->attach($this->readPermission->id);
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/invoices');
        $response->assertStatus(200);

        // 2. Staff store without create permission -> 403
        $date = now()->toDateString();
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/invoices', [
                             'customer_id' => $this->customerA->id,
                             'date' => $date,
                             'status' => 'draft',
                             'items' => [
                                 [
                                     'description' => 'Item X',
                                     'quantity' => 1,
                                     'unit_price' => 100,
                                     'gst_rate' => 18,
                                 ]
                             ]
                         ]);
        $response->assertStatus(403);

        // Assign create permission
        $this->staffA->permissions()->attach($this->createPermission->id);
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/invoices', [
                             'customer_id' => $this->customerA->id,
                             'date' => $date,
                             'status' => 'draft',
                             'items' => [
                                 [
                                     'description' => 'Item X',
                                     'quantity' => 1,
                                     'unit_price' => 100,
                                     'gst_rate' => 18,
                                 ]
                             ]
                         ]);
        $response->assertStatus(201);
    }
}

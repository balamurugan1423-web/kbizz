<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA;
    protected $companyB;
    protected $adminA;
    protected $adminB;
    protected $readPermission;

    protected $customerA;
    protected $product1;
    protected $product2;
    protected $invoiceA;
    protected $paymentA;
    protected $expenseA;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Companies
        $this->companyA = Company::create([
            'name'                => 'Company A Retail',
            'type'                => 'grocery',
            'plan'                => 'standard',
            'phone'               => '9991115551',
            'email'               => 'retailA@test.com',
            'subscription_status' => 'active',
        ]);

        $this->companyB = Company::create([
            'name'                => 'Company B Services',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '9991115552',
            'email'               => 'servB@test.com',
            'subscription_status' => 'active',
        ]);

        // 2. Setup Admin Users
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Admin Retail A',
            'email'      => 'adminretailA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991115553',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Admin Services B',
            'email'      => 'adminservB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991115554',
            'status'     => 'active',
        ]);

        // 3. Create permissions
        $this->readPermission = Permission::firstOrCreate(['name' => 'reports.read'], ['display_name' => 'View Reports', 'module' => 'reports']);

        // 4. Create seeding data for Company A reports
        $this->customerA = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Report Customer A',
            'phone'      => '9876545550',
        ]);

        $this->product1 = Product::create([
            'company_id'     => $this->companyA->id,
            'name'           => 'Product 1',
            'unit'           => 'pcs',
            'purchase_price' => 50.00,
            'sale_price'     => 100.00,
            'gst_rate'       => 0,
            'stock_quantity' => 10,
            'min_stock'      => 2,
        ]);

        $this->product2 = Product::create([
            'company_id'     => $this->companyA->id,
            'name'           => 'Product 2',
            'unit'           => 'pcs',
            'purchase_price' => 100.00,
            'sale_price'     => 200.00,
            'gst_rate'       => 0,
            'stock_quantity' => 5,
            'min_stock'      => 1,
        ]);

        // Create Invoice: Total = 3 * 100 + 2 * 200 = 700
        $this->invoiceA = Invoice::create([
            'company_id'  => $this->companyA->id,
            'customer_id' => $this->customerA->id,
            'invoice_no'  => 'INV-REP-001',
            'date'        => now()->toDateString(),
            'subtotal'    => 700.00,
            'gst_amount'  => 0.00,
            'discount'    => 0.00,
            'total'       => 700.00,
            'paid_amount' => 400.00,
            'status'      => 'sent',
        ]);

        $this->invoiceA->items()->create([
            'product_id'  => $this->product1->id,
            'description' => $this->product1->name,
            'quantity'    => 3,
            'unit_price'  => 100.00,
            'gst_rate'    => 0,
            'gst_amount'  => 0,
            'total'       => 300.00,
        ]);

        $this->invoiceA->items()->create([
            'product_id'  => $this->product2->id,
            'description' => $this->product2->name,
            'quantity'    => 2,
            'unit_price'  => 200.00,
            'gst_rate'    => 0,
            'gst_amount'  => 0,
            'total'       => 400.00,
        ]);

        // Create Payment of 400.00
        $this->paymentA = Payment::create([
            'company_id'   => $this->companyA->id,
            'invoice_id'   => $this->invoiceA->id,
            'amount'       => 400.00,
            'payment_date' => now()->toDateString(),
            'method'       => 'cash',
        ]);

        // Create Expense of 150.00
        $this->expenseA = Expense::create([
            'company_id'  => $this->companyA->id,
            'category'    => 'Rent',
            'amount'      => 150.00,
            'date'        => now()->toDateString(),
            'description' => 'Office Rent',
        ]);
    }

    /**
     * Test Profit & Loss reporting calculations.
     */
    public function test_profit_loss_reporting_calculations()
    {
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/reports/profit-loss');

        // Accrual Revenue: 700.00
        // Cash Revenue: 400.00
        // Expenses: 150.00
        // Accrual Net: 550.00
        // Cash Net: 250.00
        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.accrual_revenue', 700)
                 ->assertJsonPath('data.cash_revenue', 400)
                 ->assertJsonPath('data.total_expenses', 150)
                 ->assertJsonPath('data.net_profit_accrual', 550)
                 ->assertJsonPath('data.net_profit_cash', 250);
    }

    /**
     * Test Sales reporting & Product sales leaderboard.
     */
    public function test_sales_reporting_leaderboard()
    {
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/reports/sales');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.invoice_count', 1)
                 ->assertJsonPath('data.total', 700)
                 ->assertJsonPath('data.leaderboard.0.description', 'Product 1') // Product 1 sold 3 units, should be first
                 ->assertJsonPath('data.leaderboard.0.qty_sold', 3)
                 ->assertJsonPath('data.leaderboard.1.description', 'Product 2')
                 ->assertJsonPath('data.leaderboard.1.qty_sold', 2);
    }

    /**
     * Test Expenses categorizations reports.
     */
    public function test_expenses_categories_reporting()
    {
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/reports/expenses');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.total_expenses', 150)
                 ->assertJsonPath('data.breakdown.0.category', 'Rent')
                 ->assertJsonPath('data.breakdown.0.total_amount', 150);
    }

    /**
     * Test Real-time Inventory Valuation reports.
     */
    public function test_inventory_asset_valuation_reporting()
    {
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/reports/inventory');

        // Product 1: stock 10, cost 50, retail 100 -> Cost Value = 500, Retail = 1000
        // Product 2: stock 5, cost 100, retail 200 -> Cost Value = 500, Retail = 1000
        // Total Cost Value: 1000
        // Total Retail Value: 2000
        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.product_count', 2)
                 ->assertJsonPath('data.total_stock_qty', 15)
                 ->assertJsonPath('data.cost_valuation', 1000)
                 ->assertJsonPath('data.retail_valuation', 2000);
    }

    /**
     * Test tenant isolation for reports.
     */
    public function test_tenant_isolation_on_reports()
    {
        // Admin B fetches Profit & Loss -> should be all zeroes since Company B has no transactions
        $response = $this->actingAs($this->adminB)
                         ->getJson('/api/reports/profit-loss');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.accrual_revenue', 0)
                 ->assertJsonPath('data.cash_revenue', 0)
                 ->assertJsonPath('data.total_expenses', 0)
                 ->assertJsonPath('data.net_profit_accrual', 0)
                 ->assertJsonPath('data.net_profit_cash', 0);
    }
}

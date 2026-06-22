<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\RestaurantTable;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RestaurantApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA;
    protected $companyB;
    protected $adminA;
    protected $adminB;
    protected $productA;
    protected $productB;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Companies
        $this->companyA = Company::create([
            'name'                => 'Sree Krishna Veg',
            'type'                => 'restaurant',
            'plan'                => 'premium',
            'phone'               => '9991112221',
            'email'               => 'restA@test.com',
            'subscription_status' => 'active',
        ]);

        $this->companyB = Company::create([
            'name'                => 'Sree Krishna Veg B',
            'type'                => 'restaurant',
            'plan'                => 'premium',
            'phone'               => '9991112222',
            'email'               => 'restB@test.com',
            'subscription_status' => 'active',
        ]);

        // 2. Setup Admin Users
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Manager A',
            'email'      => 'managerA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991112223',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Manager B',
            'email'      => 'managerB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991112224',
            'status'     => 'active',
        ]);

        // 3. Setup Products (Dishes)
        $this->productA = Product::create([
            'company_id'     => $this->companyA->id,
            'name'           => 'Masala Dosa',
            'category'       => 'Main Course',
            'unit'           => 'plate',
            'purchase_price' => 20.00,
            'sale_price'     => 50.00,
            'gst_rate'       => 5,
            'stock_quantity' => 100,
            'min_stock'      => 5,
        ]);

        $this->productB = Product::create([
            'company_id'     => $this->companyB->id,
            'name'           => 'Idly',
            'category'       => 'Breakfast',
            'unit'           => 'plate',
            'purchase_price' => 10.00,
            'sale_price'     => 30.00,
            'gst_rate'       => 5,
            'stock_quantity' => 200,
            'min_stock'      => 5,
        ]);
    }

    /**
     * Test Table CRUD.
     */
    public function test_admin_can_manage_tables()
    {
        // 1. Create a dining table
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/restaurant/tables', [
                             'table_no' => 'T1',
                             'capacity' => 4,
                         ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.table_no', 'T1');

        $tableId = $response->json('data.id');

        // 2. List tables
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/restaurant/tables');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('data'));

        // 3. Delete table
        $response = $this->actingAs($this->adminA)
                         ->deleteJson("/api/restaurant/tables/{$tableId}");

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('message', 'Dining table deleted successfully.');
    }

    /**
     * Test order placement, status lifecycle, and table state transitions.
     */
    public function test_order_lifecycle_and_table_transitions()
    {
        // 1. Create a table
        $table = RestaurantTable::create([
            'company_id' => $this->companyA->id,
            'table_no'   => 'T10',
            'capacity'   => 4,
            'status'     => 'free',
        ]);

        // 2. Place an order on the table
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/restaurant/orders', [
                             'table_id' => $table->id,
                             'items'    => [
                                 [
                                     'product_id' => $this->productA->id,
                                     'quantity'   => 2,
                                     'notes'      => 'crispy',
                                 ]
                             ]
                         ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        $this->assertEquals(100, $response->json('data.total')); // 2 * 50 = 100

        $orderId = $response->json('data.id');

        // Verify table status is now occupied
        $table->refresh();
        $this->assertEquals('occupied', $table->status);

        // 3. Get orders list
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/restaurant/orders');
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('data.data'));

        // 4. Update status to preparing
        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/restaurant/orders/{$orderId}/status", [
                             'status' => 'preparing',
                         ]);
        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'preparing');

        // 5. Update status to served
        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/restaurant/orders/{$orderId}/status", [
                             'status' => 'served',
                         ]);
        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'served');

        // 6. Bill the order (table resets to free)
        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/restaurant/orders/{$orderId}/bill");
        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'billed');

        // Verify table status transitioned back to free
        $table->refresh();
        $this->assertEquals('free', $table->status);
    }

    /**
     * Test tenant isolation for dining tables and orders.
     */
    public function test_restaurant_tenant_isolation()
    {
        // Create table for Company A
        $tableA = RestaurantTable::create([
            'company_id' => $this->companyA->id,
            'table_no'   => 'TableA',
            'capacity'   => 2,
            'status'     => 'free',
        ]);

        // Create table for Company B
        $tableB = RestaurantTable::create([
            'company_id' => $this->companyB->id,
            'table_no'   => 'TableB',
            'capacity'   => 2,
            'status'     => 'free',
        ]);

        // Act as User A: list tables should only see TableA
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/restaurant/tables');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $response->assertJsonPath('data.0.table_no', 'TableA');

        // Act as User B: list tables should only see TableB
        $response = $this->actingAs($this->adminB)
                         ->getJson('/api/restaurant/tables');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $response->assertJsonPath('data.0.table_no', 'TableB');

        // Act as User A: trying to place order on Company B's table should fail
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/restaurant/orders', [
                             'table_id' => $tableB->id,
                             'items'    => [
                                 [
                                     'product_id' => $this->productA->id,
                                     'quantity'   => 1,
                                 ]
                             ]
                         ]);
        $response->assertStatus(422); // Validation error because table_id doesn't exist for Company A
    }
}

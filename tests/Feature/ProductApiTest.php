<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductApiTest extends TestCase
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
        $this->readPermission = Permission::firstOrCreate(['name' => 'products.read'], ['display_name' => 'View Products', 'module' => 'products']);
        $this->createPermission = Permission::firstOrCreate(['name' => 'products.create'], ['display_name' => 'Create Product', 'module' => 'products']);
        $this->updatePermission = Permission::firstOrCreate(['name' => 'products.update'], ['display_name' => 'Edit Product', 'module' => 'products']);
        $this->deletePermission = Permission::firstOrCreate(['name' => 'products.delete'], ['display_name' => 'Delete Product', 'module' => 'products']);
    }

    /**
     * Test full product CRUD lifecycle.
     */
    public function test_admin_can_perform_full_crud_on_products()
    {
        // 1. Create (Store) with initial stock
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/products', [
                             'name'           => 'Cotton Saree XL',
                             'category'       => 'Sarees',
                             'unit'           => 'pcs',
                             'purchase_price' => 250.00,
                             'sale_price'     => 450.00,
                             'gst_rate'       => 5,
                             'min_stock'      => 10,
                             'barcode'        => '8901234567890',
                             'initial_stock'  => 50,
                         ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.name', 'Cotton Saree XL');

        $productId = $response->json('data.id');
        $this->assertDatabaseHas('products', [
            'id'             => $productId,
            'company_id'     => $this->companyA->id,
            'stock_quantity' => 50,
        ]);

        // Verify initial stock movement logged
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $productId,
            'type'       => 'in',
            'quantity'   => 50,
        ]);

        // 2. Read (Index)
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/products');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['data', 'current_page', 'last_page']]);

        // 3. Read (Show)
        $response = $this->actingAs($this->adminA)
                         ->getJson("/api/products/{$productId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.name', 'Cotton Saree XL')
                 ->assertJsonStructure(['data', 'movements']);

        // 4. Update catalog details (does not change stock_quantity)
        $response = $this->actingAs($this->adminA)
                         ->putJson("/api/products/{$productId}", [
                             'name'           => 'Cotton Saree Premium XL',
                             'category'       => 'Sarees',
                             'unit'           => 'pcs',
                             'purchase_price' => 300.00,
                             'sale_price'     => 550.00,
                             'gst_rate'       => 5,
                             'min_stock'      => 12,
                             'barcode'        => '8901234567890',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.name', 'Cotton Saree Premium XL');

        $this->assertDatabaseHas('products', [
            'id'             => $productId,
            'name'           => 'Cotton Saree Premium XL',
            'stock_quantity' => 50, // stock remains unchanged
        ]);

        // 5. Delete (Destroy)
        $response = $this->actingAs($this->adminA)
                         ->deleteJson("/api/products/{$productId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('products', ['id' => $productId]);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $productId]);
    }

    /**
     * Test tenant isolation for products.
     */
    public function test_tenant_isolation_on_product_endpoints()
    {
        // Product in Company A
        $productA = Product::create([
            'company_id'     => $this->companyA->id,
            'name'           => 'Silk Veshti',
            'unit'           => 'pcs',
            'purchase_price' => 200,
            'sale_price'     => 350,
            'gst_rate'       => 5,
            'stock_quantity' => 20,
            'min_stock'      => 5,
        ]);

        // Admin B attempts to view Product A -> 404
        $response = $this->actingAs($this->adminB)
                         ->getJson("/api/products/{$productA->id}");
        $response->assertStatus(404);

        // Admin B attempts to adjust stock for Product A -> 404
        $response = $this->actingAs($this->adminB)
                         ->postJson("/api/products/{$productA->id}/adjust-stock", [
                             'type'     => 'in',
                             'quantity' => 10,
                             'date'     => now()->toDateString(),
                         ]);
        $response->assertStatus(404);
    }

    /**
     * Test RBAC controls on product actions.
     */
    public function test_staff_rbac_on_product_actions()
    {
        // 1. Staff index without read permission -> 403
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/products');
        $response->assertStatus(403);

        // Assign read permission
        $this->staffA->permissions()->attach($this->readPermission->id);
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/products');
        $response->assertStatus(200);

        // 2. Staff adjust stock without update permission -> 403
        $product = Product::create([
            'company_id'     => $this->companyA->id,
            'name'           => 'Shirt M',
            'unit'           => 'pcs',
            'purchase_price' => 100,
            'sale_price'     => 200,
            'gst_rate'       => 5,
            'stock_quantity' => 10,
            'min_stock'      => 2,
        ]);

        $response = $this->actingAs($this->staffA)
                         ->postJson("/api/products/{$product->id}/adjust-stock", [
                             'type'     => 'in',
                             'quantity' => 5,
                             'date'     => now()->toDateString(),
                         ]);
        $response->assertStatus(403);

        // Assign update permission
        $this->staffA->permissions()->attach($this->updatePermission->id);
        $response = $this->actingAs($this->staffA)
                         ->postJson("/api/products/{$product->id}/adjust-stock", [
                             'type'     => 'in',
                             'quantity' => 5,
                             'date'     => now()->toDateString(),
                         ]);
        $response->assertStatus(200);
    }

    /**
     * Test manual stock adjustment endpoints.
     */
    public function test_stock_adjustments_and_audit_trail()
    {
        $product = Product::create([
            'company_id'     => $this->companyA->id,
            'name'           => 'Basmati Rice 5kg',
            'unit'           => 'box',
            'purchase_price' => 400,
            'sale_price'     => 550,
            'gst_rate'       => 0,
            'stock_quantity' => 10,
            'min_stock'      => 3,
        ]);

        // 1. Stock In
        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/products/{$product->id}/adjust-stock", [
                             'type'      => 'in',
                             'quantity'  => 5,
                             'date'      => now()->toDateString(),
                             'reference' => 'Purchase PR-110',
                             'notes'     => 'Goods received.',
                         ]);

        $response->assertStatus(200);
        $product->refresh();
        $this->assertEquals(15, $product->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type'       => 'in',
            'quantity'   => 5,
            'reference'  => 'Purchase PR-110',
        ]);

        // 2. Stock Out
        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/products/{$product->id}/adjust-stock", [
                             'type'      => 'out',
                             'quantity'  => 3,
                             'date'      => now()->toDateString(),
                             'reference' => 'Spoilage',
                             'notes'     => 'Damaged boxes.',
                         ]);

        $response->assertStatus(200);
        $product->refresh();
        $this->assertEquals(12, $product->stock_quantity);

        // 3. Target adjustment override (sets absolute stock quantity)
        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/products/{$product->id}/adjust-stock", [
                             'type'      => 'adjustment',
                             'quantity'  => 20, // target is 20 (currently 12, so delta should be +8)
                             'date'      => now()->toDateString(),
                             'reference' => 'Physical Audit',
                             'notes'     => 'Audit count correction.',
                         ]);

        $response->assertStatus(200);
        $product->refresh();
        $this->assertEquals(20, $product->stock_quantity);

        // Assert movement logged the correct delta quantity of +8
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type'       => 'adjustment',
            'quantity'   => 8,
        ]);
    }

    /**
     * Test tenant unique validation on barcode.
     */
    public function test_barcode_uniqueness_is_tenant_scoped()
    {
        // Register product in Company A with barcode '11112222'
        Product::create([
            'company_id'     => $this->companyA->id,
            'name'           => 'Product 1',
            'unit'           => 'pcs',
            'purchase_price' => 10,
            'sale_price'     => 15,
            'gst_rate'       => 0,
            'stock_quantity' => 10,
            'min_stock'      => 1,
            'barcode'        => '11112222',
        ]);

        // Attempting to register another product in Company A with same barcode -> 422
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/products', [
                             'name'           => 'Product 2',
                             'unit'           => 'pcs',
                             'purchase_price' => 10,
                             'sale_price'     => 15,
                             'gst_rate'       => 0,
                             'min_stock'      => 1,
                             'barcode'        => '11112222',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors('barcode');

        // Attempting to register same barcode under Company B -> should pass
        $response = $this->actingAs($this->adminB)
                         ->postJson('/api/products', [
                             'name'           => 'Product Company B',
                             'unit'           => 'pcs',
                             'purchase_price' => 10,
                             'sale_price'     => 15,
                             'gst_rate'       => 0,
                             'min_stock'      => 1,
                             'barcode'        => '11112222',
                         ]);

        $response->assertStatus(201);
    }
}

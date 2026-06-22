<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Expense;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseApiTest extends TestCase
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
            'name'                => 'Company A Gold Shop',
            'type'                => 'gold_loan',
            'plan'                => 'standard',
            'phone'               => '9991114441',
            'email'               => 'goldA@test.com',
            'subscription_status' => 'active',
        ]);

        $this->companyB = Company::create([
            'name'                => 'Company B Apparels',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '9991114442',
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
            'phone'      => '9991114443',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Admin Apparel B',
            'email'      => 'adminapparelB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991114444',
            'status'     => 'active',
        ]);

        // 3. Setup Staff User (Company A)
        $this->staffA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Staff Gold A',
            'email'      => 'staffgoldA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'staff',
            'phone'      => '9991114445',
            'status'     => 'active',
        ]);

        // 4. Retrieve or Create Permissions
        $this->readPermission = Permission::firstOrCreate(['name' => 'expenses.read'], ['display_name' => 'View Expenses', 'module' => 'expenses']);
        $this->createPermission = Permission::firstOrCreate(['name' => 'expenses.create'], ['display_name' => 'Create Expense', 'module' => 'expenses']);
        $this->updatePermission = Permission::firstOrCreate(['name' => 'expenses.update'], ['display_name' => 'Edit Expense', 'module' => 'expenses']);
        $this->deletePermission = Permission::firstOrCreate(['name' => 'expenses.delete'], ['display_name' => 'Delete Expense', 'module' => 'expenses']);
    }

    /**
     * Test full expense CRUD lifecycle.
     */
    public function test_admin_can_perform_full_crud_on_expenses()
    {
        Storage::fake('public');
        $date = now()->toDateString();

        // 1. Create (Store) - with receipt photo attachment
        $fakeFile = UploadedFile::fake()->create('receipt.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/expenses', [
                             'category'      => 'Electricity',
                             'amount'        => 250.50,
                             'date'          => $date,
                             'description'   => 'Office electric bill',
                             'receipt_photo' => $fakeFile,
                         ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.category', 'Electricity')
                 ->assertJsonPath('data.amount', 250.50);

        $expenseId = $response->json('data.id');
        $photoPath = $response->json('data.receipt_photo');

        $this->assertNotNull($photoPath);
        Storage::disk('public')->assertExists($photoPath);

        $this->assertDatabaseHas('expenses', [
            'id'            => $expenseId,
            'company_id'    => $this->companyA->id,
            'category'      => 'Electricity',
            'amount'        => 250.50,
            'receipt_photo' => $photoPath,
        ]);

        // 2. Read (Index)
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/expenses');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['data', 'current_page', 'last_page']]);

        // 3. Read (Show)
        $response = $this->actingAs($this->adminA)
                         ->getJson("/api/expenses/{$expenseId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.category', 'Electricity');

        // 4. Update - Replace with a different photo attachment
        $newFakeFile = UploadedFile::fake()->create('receipt.pdf', 500, 'application/pdf');

        // Laravel Method Spoofing: PUT contains multipart forms must send POST with _method = PUT
        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/expenses/{$expenseId}", [
                             '_method'       => 'PUT',
                             'category'      => 'Utilities',
                             'amount'        => 300.00,
                             'date'          => $date,
                             'description'   => 'Office utility bill updated',
                             'receipt_photo' => $newFakeFile,
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.category', 'Utilities')
                 ->assertJsonPath('data.amount', 300);

        $newPhotoPath = $response->json('data.receipt_photo');

        // Verify old photo is deleted, new photo exists
        Storage::disk('public')->assertMissing($photoPath);
        Storage::disk('public')->assertExists($newPhotoPath);

        $this->assertDatabaseHas('expenses', [
            'id'            => $expenseId,
            'category'      => 'Utilities',
            'amount'        => 300.00,
            'receipt_photo' => $newPhotoPath,
        ]);

        // 5. Delete (Destroy)
        $response = $this->actingAs($this->adminA)
                         ->deleteJson("/api/expenses/{$expenseId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        // Verify file is deleted from disk and record is deleted from DB
        Storage::disk('public')->assertMissing($newPhotoPath);
        $this->assertDatabaseMissing('expenses', ['id' => $expenseId]);
    }

    /**
     * Test tenant isolation on expenses.
     */
    public function test_tenant_isolation_on_expense_endpoints()
    {
        $date = now()->toDateString();

        // Expense in Company A
        $expenseA = Expense::create([
            'company_id'  => $this->companyA->id,
            'category'    => 'Rent',
            'amount'      => 1500.00,
            'date'        => $date,
            'description' => 'Office rent A',
        ]);

        // Admin B attempts to read Expense A -> 404
        $response = $this->actingAs($this->adminB)
                         ->getJson("/api/expenses/{$expenseA->id}");
        $response->assertStatus(404);

        // Admin B attempts to delete Expense A -> 404
        $response = $this->actingAs($this->adminB)
                         ->deleteJson("/api/expenses/{$expenseA->id}");
        $response->assertStatus(404);
    }

    /**
     * Test RBAC controls on expenses.
     */
    public function test_staff_rbac_on_expense_actions()
    {
        // 1. Staff index without permission -> 403
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/expenses');
        $response->assertStatus(403);

        // Grant permission
        $this->staffA->permissions()->attach($this->readPermission->id);
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/expenses');
        $response->assertStatus(200);

        // 2. Staff create without permission -> 403
        $date = now()->toDateString();
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/expenses', [
                             'category' => 'Internet',
                             'amount'   => 50.00,
                             'date'     => $date,
                         ]);
        $response->assertStatus(403);

        // Grant permission
        $this->staffA->permissions()->attach($this->createPermission->id);
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/expenses', [
                             'category' => 'Internet',
                             'amount'   => 50.00,
                             'date'     => $date,
                         ]);
        $response->assertStatus(201);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerApiTest extends TestCase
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
            'name'                => 'Company A Gold',
            'type'                => 'gold_loan',
            'plan'                => 'standard',
            'phone'               => '9998887771',
            'email'               => 'compA@test.com',
            'subscription_status' => 'active',
        ]);

        $this->companyB = Company::create([
            'name'                => 'Company B Silks',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '9998887772',
            'email'               => 'compB@test.com',
            'subscription_status' => 'active',
        ]);

        // 2. Setup Admin Users
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Admin Company A',
            'email'      => 'adminA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9998887773',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Admin Company B',
            'email'      => 'adminB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9998887774',
            'status'     => 'active',
        ]);

        // 3. Setup Staff User (Company A)
        $this->staffA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Staff Company A',
            'email'      => 'staffA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'staff',
            'phone'      => '9998887775',
            'status'     => 'active',
        ]);

        // 4. Retrieve or Create Permissions
        $this->readPermission = Permission::firstOrCreate(['name' => 'customers.read'], ['display_name' => 'View Customers', 'module' => 'customers']);
        $this->createPermission = Permission::firstOrCreate(['name' => 'customers.create'], ['display_name' => 'Create Customer', 'module' => 'customers']);
        $this->updatePermission = Permission::firstOrCreate(['name' => 'customers.update'], ['display_name' => 'Edit Customer', 'module' => 'customers']);
        $this->deletePermission = Permission::firstOrCreate(['name' => 'customers.delete'], ['display_name' => 'Delete Customer', 'module' => 'customers']);
    }

    /**
     * Test full customer CRUD lifecycle for Admin.
     */
    public function test_admin_can_perform_full_crud_on_customers()
    {
        // 1. Create (Store)
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/customers', [
                             'name'    => 'Karthik Raja',
                             'phone'   => '9876543210',
                             'email'   => 'karthik@example.com',
                             'address' => '10, Salem Main Road, TN',
                             'aadhaar' => '123456789012',
                         ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.name', 'Karthik Raja');

        $customerId = $response->json('data.id');
        $this->assertDatabaseHas('customers', [
            'id'         => $customerId,
            'company_id' => $this->companyA->id,
            'phone'      => '9876543210',
        ]);

        // 2. Read (Index)
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/customers');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['data', 'current_page', 'last_page']]);

        // 3. Read (Show)
        $response = $this->actingAs($this->adminA)
                         ->getJson("/api/customers/{$customerId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.name', 'Karthik Raja');

        // 4. Update
        $response = $this->actingAs($this->adminA)
                         ->putJson("/api/customers/{$customerId}", [
                             'name'    => 'Karthik Raja Updated',
                             'phone'   => '9876543210', // same phone is fine
                             'email'   => 'karthik.new@example.com',
                             'address' => '12, Salem Main Road, TN',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.name', 'Karthik Raja Updated');

        $this->assertDatabaseHas('customers', [
            'id'    => $customerId,
            'name'  => 'Karthik Raja Updated',
            'email' => 'karthik.new@example.com',
        ]);

        // 5. Delete (Destroy)
        $response = $this->actingAs($this->adminA)
                         ->deleteJson("/api/customers/{$customerId}");

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('customers', ['id' => $customerId]);
    }

    /**
     * Test tenant isolation for customers.
     */
    public function test_tenant_isolation_on_customer_endpoints()
    {
        // Admin A creates a customer
        $customerA = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Customer A',
            'phone'      => '9000000001',
        ]);

        // Admin B tries to view Customer A -> should return 404 since it's scoped out
        $response = $this->actingAs($this->adminB)
                         ->getJson("/api/customers/{$customerA->id}");

        $response->assertStatus(404);

        // Admin B tries to update Customer A -> 404
        $response = $this->actingAs($this->adminB)
                         ->putJson("/api/customers/{$customerA->id}", [
                             'name'  => 'Hacked Name',
                             'phone' => '9000000001',
                         ]);

        $response->assertStatus(404);

        // Admin B tries to delete Customer A -> 404
        $response = $this->actingAs($this->adminB)
                         ->deleteJson("/api/customers/{$customerA->id}");

        $response->assertStatus(404);
    }

    /**
     * Test staff permissions and RBAC on Customer actions.
     */
    public function test_staff_rbac_on_customer_actions()
    {
        // 1. Staff A index search without read permission -> 403
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/customers');

        $response->assertStatus(403);

        // Assign read permission
        $this->staffA->permissions()->attach($this->readPermission->id);

        // Staff A index -> 200
        $response = $this->actingAs($this->staffA)
                         ->getJson('/api/customers');

        $response->assertStatus(200);

        // 2. Staff A store without create permission -> 403
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/customers', [
                             'name'  => 'Forbidden Customer',
                             'phone' => '9000000002',
                         ]);

        $response->assertStatus(403);

        // Assign create permission
        $this->staffA->permissions()->attach($this->createPermission->id);

        // Staff A store -> 201
        $response = $this->actingAs($this->staffA)
                         ->postJson('/api/customers', [
                             'name'  => 'Allowed Customer',
                             'phone' => '9000000002',
                         ]);

        $response->assertStatus(201);
    }

    /**
     * Test unique constraints per company.
     */
    public function test_unique_constraints_are_tenant_scoped()
    {
        // Register customer in Company A with phone 9876543210
        Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'First Customer',
            'phone'      => '9876543210',
            'aadhaar'    => '111122223333',
        ]);

        // Attempting to register another customer in Company A with same phone -> 422
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/customers', [
                             'name'  => 'Duplicate Phone Customer',
                             'phone' => '9876543210',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors('phone');

        // Attempting to register another customer in Company A with same Aadhaar -> 422
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/customers', [
                             'name'    => 'Duplicate Aadhaar Customer',
                             'phone'   => '9000000005',
                             'aadhaar' => '111122223333',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors('aadhaar');

        // Attempting to register same phone and Aadhaar under Company B -> should pass
        $response = $this->actingAs($this->adminB)
                         ->postJson('/api/customers', [
                             'name'    => 'Company B Customer',
                             'phone'   => '9876543210',
                             'aadhaar' => '111122223333',
                         ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('customers', [
            'company_id' => $this->companyB->id,
            'phone'      => '9876543210',
            'aadhaar'    => '111122223333',
        ]);
    }

    /**
     * Test customer photo upload mock.
     */
    public function test_customer_photo_can_be_uploaded_and_removed()
    {
        Storage::fake('public');

        $fakePhoto = UploadedFile::fake()->create('customer_avatar.jpg', 100, 'image/jpeg');

        // Store customer with photo
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/customers', [
                             'name'  => 'Mani G',
                             'phone' => '9500000123',
                             'photo' => $fakePhoto,
                         ]);

        $response->assertStatus(201);
        $customerData = $response->json('data');

        $this->assertNotNull($customerData['photo']);
        
        // Assert storage has the file
        Storage::disk('public')->assertExists($customerData['photo']);

        $customerId = $customerData['id'];

        // Perform mock update with new photo
        $newFakePhoto = UploadedFile::fake()->create('new_avatar.png', 100, 'image/png');
        $updateResponse = $this->actingAs($this->adminA)
                               ->postJson("/api/customers/{$customerId}", [
                                   '_method' => 'PUT',
                                   'name'    => 'Mani G Updated',
                                   'phone'   => '9500000123',
                                   'photo'   => $newFakePhoto,
                               ]);

        $updateResponse->assertStatus(200);
        $updatedData = $updateResponse->json('data');

        // Old file deleted, new file exists
        Storage::disk('public')->assertMissing($customerData['photo']);
        Storage::disk('public')->assertExists($updatedData['photo']);

        // Delete customer
        $deleteResponse = $this->actingAs($this->adminA)
                               ->deleteJson("/api/customers/{$customerId}");

        $deleteResponse->assertStatus(200);
        
        // Assert file deleted completely
        Storage::disk('public')->assertMissing($updatedData['photo']);
    }
}

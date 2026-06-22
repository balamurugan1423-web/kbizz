<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA;
    protected $companyB;
    protected $userA;
    protected $userB;
    protected $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        // Clear existing records to isolate assertions (reverted automatically by DatabaseTransactions)
        AuditLog::query()->delete();
        Customer::query()->delete();

        // Create Company A
        $this->companyA = Company::create([
            'name'                => 'Company A',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '1111111111',
            'email'               => 'companyA@test.com',
            'subscription_status' => 'active',
        ]);

        // Create User A
        $this->userA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'User A',
            'email'      => 'userA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '1111111112',
            'status'     => 'active',
        ]);

        // Create Company B
        $this->companyB = Company::create([
            'name'                => 'Company B',
            'type'                => 'grocery',
            'plan'                => 'basic',
            'phone'               => '2222222222',
            'email'               => 'companyB@test.com',
            'subscription_status' => 'active',
        ]);

        // Create User B
        $this->userB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'User B',
            'email'      => 'userB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '2222222223',
            'status'     => 'active',
        ]);

        // Create Super Admin
        $this->superAdmin = User::create([
            'name'     => 'Super Admin',
            'email'    => 'super@kbizz.in',
            'password' => bcrypt('password123'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);
    }

    /**
     * Test that model operations trigger audit logging automatically.
     */
    public function test_model_activity_logging_triggers()
    {
        Auth::login($this->userA);

        // 1. Create a customer
        $customer = Customer::create([
            'name'  => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@test.com',
            'photo' => 'should_be_masked_photo_data_123',
        ]);

        // Check audit log for 'created'
        $logCreated = AuditLog::where('model', 'Customer')
            ->where('record_id', $customer->id)
            ->where('action', 'created')
            ->first();

        $this->assertNotNull($logCreated);
        $this->assertEquals($this->userA->id, $logCreated->user_id);
        $this->assertEquals($this->companyA->id, $logCreated->company_id);
        
        // Assert sensitive attribute 'photo' is masked/unset
        $this->assertArrayNotHasKey('photo', $logCreated->new_values);
        $this->assertEquals('John Doe', $logCreated->new_values['name']);

        // 2. Update the customer
        $customer->update([
            'name' => 'John Modified',
        ]);

        // Check audit log for 'updated'
        $logUpdated = AuditLog::where('model', 'Customer')
            ->where('record_id', $customer->id)
            ->where('action', 'updated')
            ->first();

        $this->assertNotNull($logUpdated);
        $this->assertEquals('John Modified', $logUpdated->new_values['name']);
        $this->assertEquals('John Doe', $logUpdated->old_values['name']);

        // 3. Delete the customer
        $customerId = $customer->id;
        $customer->delete();

        // Check audit log for 'deleted'
        $logDeleted = AuditLog::where('model', 'Customer')
            ->where('record_id', $customerId)
            ->where('action', 'deleted')
            ->first();

        $this->assertNotNull($logDeleted);
        $this->assertEquals('John Modified', $logDeleted->old_values['name']);
    }

    /**
     * Test that audit logs respect tenant scoping.
     */
    public function test_audit_logs_tenant_isolation()
    {
        // User A context
        Auth::login($this->userA);
        Customer::create([
            'name'  => 'Customer Company A',
            'phone' => '1234567890',
        ]);

        // User B context
        Auth::logout();
        Auth::login($this->userB);
        Customer::create([
            'name'  => 'Customer Company B',
            'phone' => '0987654321',
        ]);

        // Under User B context, verify Company A's audit logs are not visible
        $logs = AuditLog::all();
        $this->assertEquals(1, $logs->count());
        $this->assertEquals($this->companyB->id, $logs->first()->company_id);

        // Test API Endpoint with User B (Tenant Scoped)
        $response = $this->actingAs($this->userB)
            ->getJson('/api/audit-logs');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Customer', $response->json('data.0.model'));

        // Test API Endpoint with Super Admin (Bypasses Tenant scoping)
        $responseSuper = $this->actingAs($this->superAdmin)
            ->getJson('/api/audit-logs');

        $responseSuper->assertStatus(200);
        // Super admin should see both created logs
        $this->assertCount(2, $responseSuper->json('data'));
    }
}

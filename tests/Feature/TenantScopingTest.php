<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TenantScopingTest extends TestCase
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
     * Test that Company A queries do not retrieve Company B data.
     */
    public function test_tenant_query_scoping_isolation()
    {
        // Act as User A
        Auth::login($this->userA);

        // Create customer for Company A (company_id should be automatically populated by trait)
        $customerA = Customer::create([
            'name'  => 'Customer A',
            'phone' => '9999999991',
        ]);

        $this->assertEquals($this->companyA->id, $customerA->company_id);

        // Act as User B
        Auth::logout();
        Auth::login($this->userB);

        // Create customer for Company B
        $customerB = Customer::create([
            'name'  => 'Customer B',
            'phone' => '9999999992',
        ]);

        $this->assertEquals($this->companyB->id, $customerB->company_id);

        // Under User B context, verify customer A is NOT visible
        $this->assertFalse(Customer::where('id', $customerA->id)->exists());
        $this->assertEquals(1, Customer::count()); // Should only count Customer B

        // Act as User A again
        Auth::logout();
        Auth::login($this->userA);

        // Under User A context, verify customer B is NOT visible
        $this->assertFalse(Customer::where('id', $customerB->id)->exists());
        $this->assertEquals(1, Customer::count()); // Should only count Customer A
    }

    /**
     * Test that Super Admin can see all tenant records.
     */
    public function test_super_admin_bypasses_tenant_scoping()
    {
        // Create records directly under both companies
        Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Customer A',
            'phone'      => '9999999991',
        ]);

        Customer::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Customer B',
            'phone'      => '9999999992',
        ]);

        // Act as Super Admin
        Auth::login($this->superAdmin);

        // Verify Super Admin can query and see both customers
        $this->assertEquals(2, Customer::count());
        $this->assertTrue(Customer::where('name', 'Customer A')->exists());
        $this->assertTrue(Customer::where('name', 'Customer B')->exists());
    }
}

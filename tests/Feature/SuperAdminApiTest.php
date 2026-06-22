<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SuperAdminApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $superAdmin;
    protected $tenantAdmin;
    protected $companyA;
    protected $companyB;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Super Admin User
        $this->superAdmin = User::create([
            'name'     => 'Super Admin',
            'email'    => 'super@kbizz.in',
            'password' => bcrypt('password123'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);

        // Create Tenant Company A
        $this->companyA = Company::create([
            'name'                => 'Company A',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '1111111111',
            'email'               => 'companyA@test.com',
            'subscription_status' => 'trial',
            'trial_ends_at'       => now()->addDays(10)->toDateString(),
        ]);

        // Create Tenant Admin User
        $this->tenantAdmin = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Tenant Admin',
            'email'      => 'admin@companyA.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '1111111112',
            'status'     => 'active',
        ]);

        // Create Tenant Company B
        $this->companyB = Company::create([
            'name'                => 'Company B',
            'type'                => 'grocery',
            'plan'                => 'premium',
            'phone'               => '2222222222',
            'email'               => 'companyB@test.com',
            'subscription_status' => 'active',
        ]);
    }

    /**
     * Test that standard tenant admins/users are blocked from super admin routes.
     */
    public function test_tenant_admin_blocked_from_super_admin_endpoints()
    {
        $this->actingAs($this->tenantAdmin, 'sanctum');

        // Attempt listing companies
        $response = $this->getJson('/api/admin/companies');
        $response->assertStatus(403)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Unauthorized. Super Admin access required.',
                 ]);

        // Attempt viewing revenue stats
        $response = $this->getJson('/api/admin/revenue/stats');
        $response->assertStatus(403);
    }

    /**
     * Test that Super Admin can list all companies.
     */
    public function test_super_admin_can_list_companies()
    {
        $this->actingAs($this->superAdmin, 'sanctum');

        $response = $this->getJson('/api/admin/companies');
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                 ]);

        $this->assertGreaterThanOrEqual(2, count($response->json('data.data')));
    }

    /**
     * Test that Super Admin can retrieve specific company details.
     */
    public function test_super_admin_can_get_company_details()
    {
        $this->actingAs($this->superAdmin, 'sanctum');

        $response = $this->getJson('/api/admin/companies/' . $this->companyA->id);
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'company' => [
                             'id' => $this->companyA->id,
                             'name' => 'Company A',
                         ]
                     ]
                 ]);
    }

    /**
     * Test that Super Admin can update company plan and subscription state.
     */
    public function test_super_admin_can_update_company_settings()
    {
        $this->actingAs($this->superAdmin, 'sanctum');

        $newTrialDate = now()->addDays(20)->toDateString();

        $response = $this->putJson('/api/admin/companies/' . $this->companyA->id, [
            'plan' => 'standard',
            'subscription_status' => 'active',
            'trial_ends_at' => $newTrialDate,
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Company settings updated successfully.',
                 ]);

        $this->companyA->refresh();
        $this->assertEquals('standard', $this->companyA->plan);
        $this->assertEquals('active', $this->companyA->subscription_status);
        $this->assertEquals($newTrialDate, $this->companyA->trial_ends_at?->toDateString());
    }

    /**
     * Test that Super Admin can delete tenant company.
     */
    public function test_super_admin_can_delete_company()
    {
        $this->actingAs($this->superAdmin, 'sanctum');

        $response = $this->deleteJson('/api/admin/companies/' . $this->companyB->id);
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Tenant company deleted successfully.',
                 ]);

        $this->assertFalse(Company::where('id', $this->companyB->id)->exists());
    }

    /**
     * Test platform revenue stats telemetry endpoints.
     */
    public function test_super_admin_can_retrieve_revenue_stats()
    {
        // Record mock paid payments
        SubscriptionPayment::create([
            'company_id' => $this->companyA->id,
            'razorpay_order_id' => 'order_sa_1',
            'razorpay_payment_id' => 'pay_sa_1',
            'amount' => 499.00,
            'plan' => 'basic',
            'status' => 'paid',
        ]);

        SubscriptionPayment::create([
            'company_id' => $this->companyB->id,
            'razorpay_order_id' => 'order_sa_2',
            'razorpay_payment_id' => 'pay_sa_2',
            'amount' => 1999.00,
            'plan' => 'premium',
            'status' => 'paid',
        ]);

        $this->actingAs($this->superAdmin, 'sanctum');

        $response = $this->getJson('/api/admin/revenue/stats');
        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'total_earnings' => 2498.00,
                         'mrr' => 2498.00,
                     ]
                 ]);

        $this->assertNotEmpty($response->json('data.payment_history.data'));
        $this->assertNotEmpty($response->json('data.chart_data'));
    }
}

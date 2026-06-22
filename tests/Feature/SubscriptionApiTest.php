<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SubscriptionApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA;
    protected $companyB;
    protected $adminA;
    protected $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Companies
        $this->companyA = Company::create([
            'name'                => 'Company A Finance',
            'type'                => 'grocery',
            'plan'                => 'basic',
            'phone'               => '9991112221',
            'email'               => 'compA@test.com',
            'subscription_status' => 'trial',
            'trial_ends_at'       => now()->addDays(14),
        ]);

        $this->companyB = Company::create([
            'name'                => 'Company B Textiles',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '9991112222',
            'email'               => 'compB@test.com',
            'subscription_status' => 'trial',
            'trial_ends_at'       => now()->addDays(14),
        ]);

        // 2. Setup Admin Users
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Admin A',
            'email'      => 'adminA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991112223',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Admin B',
            'email'      => 'adminB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9991112224',
            'status'     => 'active',
        ]);
    }

    /**
     * Test getting current subscription status.
     */
    public function test_can_retrieve_subscription_status()
    {
        $response = $this->actingAs($this->adminA)
                         ->getJson('/api/subscription/status');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.plan', 'basic');
        $response->assertJsonPath('data.subscription_status', 'trial');
    }

    /**
     * Test Upgrade order creation and payment verification.
     */
    public function test_subscription_creation_and_upgrade_lifecycle()
    {
        // 1. Create upgrade order for Premium plan
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/subscription/create-order', [
                             'plan' => 'premium',
                         ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('is_mock', true);
        $response->assertJsonPath('plan', 'premium');

        $orderId = $response->json('razorpay_order_id');
        $this->assertNotEmpty($orderId);

        // Verify pending payment recorded in database
        $this->assertDatabaseHas('subscription_payments', [
            'company_id'        => $this->companyA->id,
            'razorpay_order_id' => $orderId,
            'plan'              => 'premium',
            'status'            => 'pending',
        ]);

        // 2. Verify payment (simulated success)
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/subscription/verify', [
                             'razorpay_order_id'   => $orderId,
                             'razorpay_payment_id' => 'pay_test_12345',
                             'razorpay_signature'  => 'sig_test_12345',
                         ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.plan', 'premium');
        $response->assertJsonPath('data.subscription_status', 'active');

        // Verify database tables updated
        $this->companyA->refresh();
        $this->assertEquals('premium', $this->companyA->plan);
        $this->assertEquals('active', $this->companyA->subscription_status);

        // Verify active subscription recorded
        $this->assertDatabaseHas('subscriptions', [
            'company_id' => $this->companyA->id,
            'plan'       => 'premium',
            'payment_id' => 'pay_test_12345',
            'status'     => 'active',
        ]);

        // Verify payment record marked paid
        $this->assertDatabaseHas('subscription_payments', [
            'company_id'          => $this->companyA->id,
            'razorpay_order_id'   => $orderId,
            'razorpay_payment_id' => 'pay_test_12345',
            'status'              => 'paid',
        ]);
    }

    /**
     * Test tenant isolation safeguards on payment checkout orders.
     */
    public function test_subscription_tenant_isolation()
    {
        // 1. Create order as User A
        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/subscription/create-order', [
                             'plan' => 'standard',
                         ]);
        $orderId = $response->json('razorpay_order_id');

        // 2. User B tries to verify payment for User A's order ID (should fail)
        $response = $this->actingAs($this->adminB)
                         ->postJson('/api/subscription/verify', [
                             'razorpay_order_id'   => $orderId,
                             'razorpay_payment_id' => 'pay_hack_12345',
                             'razorpay_signature'  => 'sig_hack_12345',
                         ]);

        // Should return 404 ModelNotFoundException because User B is scoped to Company B 
        // and cannot see Company A's payment record via Global Tenant Scope.
        $response->assertStatus(404);

        // Verify Company B remains basic
        $this->companyB->refresh();
        $this->assertEquals('basic', $this->companyB->plan);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\ChitGroup;
use App\Models\ChitMember;
use App\Models\ChitAuction;
use App\Models\ChitCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ChitFundApiTest extends TestCase
{
    use DatabaseTransactions;

    protected $companyA; // Premium
    protected $companyB; // Basic
    protected $adminA;
    protected $adminB;
    protected $customerA1;
    protected $customerA2;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create Premium Company A
        $this->companyA = Company::create([
            'name'                => 'Sri Chit Finance',
            'type'                => 'chit',
            'plan'                => 'premium',
            'phone'               => '9876500001',
            'email'               => 'premiumChitA@test.com',
            'subscription_status' => 'active',
        ]);

        // 2. Create Basic Company B
        $this->companyB = Company::create([
            'name'                => 'Retail Store B',
            'type'                => 'grocery',
            'plan'                => 'basic',
            'phone'               => '9876500002',
            'email'               => 'basicChitB@test.com',
            'subscription_status' => 'active',
        ]);

        // 3. Setup Admins
        $this->adminA = User::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Owner Premium Chit',
            'email'      => 'ownerChitA@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9876500003',
            'status'     => 'active',
        ]);

        $this->adminB = User::create([
            'company_id' => $this->companyB->id,
            'name'       => 'Owner Basic Retail',
            'email'      => 'ownerChitB@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9876500004',
            'status'     => 'active',
        ]);

        // 4. Setup Customers in Premium A
        $this->customerA1 = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Chit Customer 1',
            'phone'      => '9876500005',
            'email'      => 'cust1@test.com',
        ]);

        $this->customerA2 = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Chit Customer 2',
            'phone'      => '9876500006',
            'email'      => 'cust2@test.com',
        ]);
    }

    /**
     * Test basic tier gets blocked.
     */
    public function test_basic_plan_tier_gets_blocked_from_chit_funds()
    {
        $response = $this->actingAs($this->adminB)
                         ->getJson('/api/chit-groups');

        $response->assertStatus(403)
                 ->assertJsonPath('success', false)
                 ->assertJsonFragment(['message' => 'Chit Fund management is restricted to premium plan subscriptions.']);
    }

    /**
     * Test premium admin can CRUD chit groups and add members.
     */
    public function test_premium_admin_crud_chit_group()
    {
        // 1. Create Chit Group (Pool)
        $payload = [
            'name'            => 'Madurai Textile Pool A',
            'total_amount'    => 100000,
            'members_count'   => 2, // small for testing
            'duration_months' => 10,
            'start_date'      => '2026-06-01',
        ];

        $response = $this->actingAs($this->adminA)
                         ->postJson('/api/chit-groups', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['name', 'monthly_amount']]);

        $groupId = $response->json('data.id');
        $this->assertEquals(10000.0, $response->json('data.monthly_amount'));

        // 2. Add Member 1
        $memberResp1 = $this->actingAs($this->adminA)
                           ->postJson("/api/chit-groups/{$groupId}/members", [
                               'customer_id' => $this->customerA1->id,
                           ]);
        $memberResp1->assertStatus(201)
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('data.ticket_no', '1');

        // 3. Add Member 2
        $memberResp2 = $this->actingAs($this->adminA)
                           ->postJson("/api/chit-groups/{$groupId}/members", [
                               'customer_id' => $this->customerA2->id,
                           ]);
        $memberResp2->assertStatus(201)
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('data.ticket_no', '2');

        // 4. Try to add 3rd member -> should fail (capacity = 2)
        $customerA3 = Customer::create([
            'company_id' => $this->companyA->id,
            'name'       => 'Chit Customer 3',
            'phone'      => '9876500007',
            'email'      => 'cust3@test.com',
        ]);
        
        $memberResp3 = $this->actingAs($this->adminA)
                           ->postJson("/api/chit-groups/{$groupId}/members", [
                               'customer_id' => $customerA3->id,
                           ]);
        $memberResp3->assertStatus(422)
                    ->assertJsonPath('success', false)
                    ->assertJsonFragment(['message' => 'Chit group capacity limit reached.']);
    }

    /**
     * Test record auction and collections billing.
     */
    public function test_record_auction_generates_collections()
    {
        // 1. Create Chit Group (Capacity = 2)
        $group = ChitGroup::create([
            'company_id'      => $this->companyA->id,
            'name'            => 'Madurai Retailers Pool',
            'total_amount'    => 50000,
            'monthly_amount'  => 25000,
            'members_count'   => 2,
            'duration_months' => 2,
            'start_date'      => '2026-06-01',
            'status'          => 'active',
        ]);

        // Enroll both members
        $member1 = ChitMember::create([
            'chit_group_id' => $group->id,
            'customer_id'   => $this->customerA1->id,
            'ticket_no'     => '1',
            'joined_date'   => '2026-06-01',
            'status'        => 'active'
        ]);

        $member2 = ChitMember::create([
            'chit_group_id' => $group->id,
            'customer_id'   => $this->customerA2->id,
            'ticket_no'     => '2',
            'joined_date'   => '2026-06-01',
            'status'        => 'active'
        ]);

        // 2. Perform auction for Month 1. Max bid discount = 50000 * 40% = 20000.
        // Winner bids 10000 discount.
        // Company commission = 5% of 50000 = 2500.
        // Payout = 50000 - 10000 - 2500 = 37500.
        // Dividend per member = 10000 / 2 = 5000.
        // Monthly installment paid = 25000 - 5000 = 20000.
        $payload = [
            'month_no'          => 1,
            'won_by_member_id'  => $member1->id,
            'bid_amount'        => 10000,
            'payment_method'    => 'upi',
            'payment_reference' => 'ref_txn_auc',
        ];

        $response = $this->actingAs($this->adminA)
                         ->postJson("/api/chit-groups/{$group->id}/auctions", $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.prize_amount_paid', 37500)
                 ->assertJsonPath('data.dividend_per_member', 5000);

        // 3. Verify collections generated for all members for Month 1
        $this->assertDatabaseHas('chit_collections', [
            'chit_group_id'  => $group->id,
            'chit_member_id' => $member1->id,
            'month_no'       => 1,
            'amount'         => 20000.00, // 25000 - 5000 dividend
            'status'         => 'pending'
        ]);

        $this->assertDatabaseHas('chit_collections', [
            'chit_group_id'  => $group->id,
            'chit_member_id' => $member2->id,
            'month_no'       => 1,
            'amount'         => 20000.00,
            'status'         => 'pending'
        ]);

        // 4. Pay installment collection bill
        $collection = ChitCollection::where('chit_member_id', $member1->id)
                                    ->where('month_no', 1)
                                    ->first();

        $payResponse = $this->actingAs($this->adminA)
                            ->postJson("/api/chit-groups/{$group->id}/collections/{$collection->id}/pay", [
                                'payment_method' => 'cash'
                            ]);

        $payResponse->assertStatus(200)
                    ->assertJsonPath('success', true);

        $this->assertEquals('paid', $collection->fresh()->status);
    }
}

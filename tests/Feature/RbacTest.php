<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use DatabaseTransactions;

    protected $company;
    protected $adminUser;
    protected $staffUser;
    protected $permission;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Company
        $this->company = Company::create([
            'name'                => 'Test Company',
            'type'                => 'textile',
            'plan'                => 'premium',
            'phone'               => '9876543210',
            'email'               => 'company@test.com',
            'subscription_status' => 'active',
        ]);

        // Create Admin User
        $this->adminUser = User::create([
            'company_id' => $this->company->id,
            'name'       => 'Admin Owner',
            'email'      => 'admin@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'admin',
            'phone'      => '9876543211',
            'status'     => 'active',
        ]);

        // Create Staff User
        $this->staffUser = User::create([
            'company_id' => $this->company->id,
            'name'       => 'Staff Member',
            'email'      => 'staff@test.com',
            'password'   => bcrypt('password123'),
            'role'       => 'staff',
            'phone'      => '9876543212',
            'status'     => 'active',
        ]);

        // Retrieve or Create permission
        $this->permission = Permission::firstOrCreate([
            'name' => 'customers.create',
        ], [
            'display_name' => 'Create Customer',
            'module'       => 'customers',
        ]);
    }

    /**
     * Test that Admin user can access staff endpoints.
     */
    public function test_admin_has_full_access()
    {
        $response = $this->actingAs($this->adminUser)
                         ->getJson('/api/staff');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);
    }

    /**
     * Test that Staff user is blocked from admin staff endpoints.
     */
    public function test_staff_is_blocked_from_admin_actions()
    {
        $response = $this->actingAs($this->staffUser)
                         ->getJson('/api/staff');

        $response->assertStatus(403)
                 ->assertJsonPath('success', false)
                 ->assertJsonPath('message', 'Unauthorized. Only admins can manage staff.');
    }

    /**
     * Test that Staff user is blocked from endpoints if permission is not assigned.
     */
    public function test_staff_blocked_without_permission()
    {
        // Wrap a mock route in check permission middleware dynamically
        $this->app['router']->get('/test-protected-route', function () {
            return response()->json(['success' => true]);
        })->middleware(['web', 'auth:sanctum', 'permission:customers.create']);

        $response = $this->actingAs($this->staffUser)
                         ->getJson('/test-protected-route');

        $response->assertStatus(403)
                 ->assertJsonPath('success', false)
                 ->assertJsonPath('message', 'You do not have permission to perform this action.');
    }

    /**
     * Test that Staff user is allowed when permission is assigned.
     */
    public function test_staff_allowed_with_permission()
    {
        // Assign permission to staff user
        $this->staffUser->permissions()->attach($this->permission->id);

        $this->app['router']->get('/test-protected-route', function () {
            return response()->json(['success' => true]);
        })->middleware(['web', 'auth:sanctum', 'permission:customers.create']);

        $response = $this->actingAs($this->staffUser)
                         ->getJson('/test-protected-route');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);
    }
}

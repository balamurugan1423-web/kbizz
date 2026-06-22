<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test successful company and user registration.
     */
    public function test_user_can_register_company_and_admin()
    {
        $response = $this->postJson('/api/auth/register', [
            'company_name'          => 'Test Company',
            'company_type'          => 'textile',
            'company_phone'         => '9876543210',
            'company_email'         => 'biz@testcompany.com',
            'gst_no'                => '33ABCDE1234F1Z5',
            'address'               => '123 Main St',
            'name'                  => 'Admin User',
            'phone'                 => '9876543211',
            'email'                 => 'admin@testcompany.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'success',
                     'message',
                     'token',
                     'user' => [
                         'id',
                         'name',
                         'email',
                         'role',
                         'company' => [
                             'id',
                             'name',
                             'type',
                             'plan',
                         ],
                     ],
                 ]);

        $this->assertDatabaseHas('companies', ['email' => 'biz@testcompany.com']);
        $this->assertDatabaseHas('users', ['email' => 'admin@testcompany.com']);
    }

    /**
     * Test registration validations.
     */
    public function test_registration_validation_rules()
    {
        $response = $this->postJson('/api/auth/register', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['company_name', 'company_type', 'company_phone', 'company_email', 'name', 'email', 'password']);
    }

    /**
     * Test successful login.
     */
    public function test_user_can_login_with_valid_credentials()
    {
        $company = Company::create([
            'name'                => 'My Business',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '9876543210',
            'email'               => 'biz@mybusiness.com',
            'subscription_status' => 'active',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'name'       => 'Murugan K',
            'email'      => 'murugan@mybusiness.com',
            'password'   => Hash::make('password123'),
            'role'       => 'admin',
            'phone'      => '9876543210',
            'status'     => 'active',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'murugan@mybusiness.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'message', 'token', 'user'])
                 ->assertJsonPath('user.email', 'murugan@mybusiness.com');
    }

    /**
     * Test failed login.
     */
    public function test_user_cannot_login_with_invalid_credentials()
    {
        $company = Company::create([
            'name'                => 'My Business',
            'type'                => 'textile',
            'plan'                => 'basic',
            'phone'               => '9876543210',
            'email'               => 'biz@mybusiness.com',
        ]);

        User::create([
            'company_id' => $company->id,
            'name'       => 'Murugan K',
            'email'      => 'murugan@mybusiness.com',
            'password'   => Hash::make('password123'),
            'role'       => 'admin',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'murugan@mybusiness.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
                 ->assertJsonPath('success', false);
    }

    /**
     * Test logout.
     */
    public function test_user_can_logout()
    {
        $company = Company::create([
            'name'  => 'My Business',
            'type'  => 'textile',
            'phone' => '9876543210',
            'email' => 'biz@mybusiness.com',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'name'       => 'Murugan K',
            'email'      => 'murugan@mybusiness.com',
            'password'   => Hash::make('password123'),
            'role'       => 'admin',
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/auth/logout');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        $this->assertEmpty($user->tokens);
    }
}

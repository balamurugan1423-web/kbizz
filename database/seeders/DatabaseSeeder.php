<?php
namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin (no company)
        User::create([
            'name'     => 'KBizz Admin',
            'email'    => 'admin@kbizz.in',
            'password' => Hash::make('Admin@123'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);

        // 2. Demo company — Gold Loan shop
        $company = Company::create([
            'name'                => 'Sri Murugan Gold Finance',
            'type'                => 'gold_loan',
            'plan'                => 'premium',
            'gst_no'              => '33ABCDE1234F1Z5',
            'phone'               => '9876543210',
            'email'               => 'demo@kbizz.in',
            'address'             => '12, Main Road, Madurai - 625001',
            'subscription_status' => 'trial',
            'trial_ends_at'       => now()->addDays(14),
        ]);

        // 3. Company admin user
        User::create([
            'company_id' => $company->id,
            'name'       => 'Demo Admin',
            'email'      => 'demo@kbizz.in',
            'password'   => Hash::make('Demo@123'),
            'role'       => 'admin',
            'phone'      => '9876543210',
            'status'     => 'active',
        ]);

        // 4. Seed system permissions
        $permissions = [
            ['name' => 'customers.create', 'display_name' => 'Create Customer', 'module' => 'customers'],
            ['name' => 'customers.read',   'display_name' => 'View Customers', 'module' => 'customers'],
            ['name' => 'customers.update', 'display_name' => 'Edit Customer',   'module' => 'customers'],
            ['name' => 'customers.delete', 'display_name' => 'Delete Customer', 'module' => 'customers'],

            ['name' => 'products.create',  'display_name' => 'Create Product',  'module' => 'products'],
            ['name' => 'products.read',    'display_name' => 'View Products',    'module' => 'products'],
            ['name' => 'products.update',  'display_name' => 'Edit Product',    'module' => 'products'],
            ['name' => 'products.delete',  'display_name' => 'Delete Product',  'module' => 'products'],

            ['name' => 'invoices.create',  'display_name' => 'Create Invoice',  'module' => 'invoices'],
            ['name' => 'invoices.read',    'display_name' => 'View Invoices',    'module' => 'invoices'],
            ['name' => 'invoices.update',  'display_name' => 'Edit Invoice',    'module' => 'invoices'],
            ['name' => 'invoices.delete',  'display_name' => 'Delete Invoice',  'module' => 'invoices'],
            ['name' => 'invoices.export',  'display_name' => 'Export Invoices',  'module' => 'invoices'],

            ['name' => 'reports.view',     'display_name' => 'View Reports',     'module' => 'reports'],
            ['name' => 'settings.manage',  'display_name' => 'Manage Settings',  'module' => 'settings'],
            ['name' => 'users.manage',     'display_name' => 'Manage Staff',     'module' => 'users'],
        ];

        foreach ($permissions as $permission) {
            \App\Models\Permission::create($permission);
        }
    }
}
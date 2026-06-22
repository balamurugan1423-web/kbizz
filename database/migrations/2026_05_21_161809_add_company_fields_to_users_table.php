<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add after 'id'
            $table->foreignId('company_id')
                  ->nullable()         // null = super admin
                  ->after('id')
                  ->constrained('companies')
                  ->nullOnDelete();
            $table->enum('role', ['super_admin', 'admin', 'staff'])
                  ->default('admin')
                  ->after('company_id');
            $table->string('phone', 15)->nullable()->after('role');
            $table->enum('status', ['active', 'inactive'])
                  ->default('active')->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'role', 'phone', 'status']);
        });
    }
};
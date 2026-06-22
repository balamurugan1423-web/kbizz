<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chit_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->string('name');
            $table->decimal('total_amount', 14, 2);    // e.g. ₹1,00,000
            $table->decimal('monthly_amount', 12, 2);  // total / duration
            $table->integer('members_count');
            $table->integer('duration_months');
            $table->date('start_date');
            $table->enum('status', ['active', 'completed', 'cancelled'])
                  ->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chit_groups');
    }
};
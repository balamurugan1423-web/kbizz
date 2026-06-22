<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_finance_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->foreignId('customer_id')
                  ->constrained('customers')
                  ->cascadeOnDelete();
            $table->string('loan_no');
            $table->date('loan_date');
            $table->decimal('principal_amount', 12, 2);
            $table->decimal('interest_rate_percent', 5, 2);
            $table->decimal('interest_amount', 12, 2)->nullable();
            $table->decimal('gst_rate', 5, 2)->default(18.00);
            $table->decimal('gst_amount', 12, 2)->nullable();
            $table->decimal('total_collectable', 12, 2)->nullable();
            $table->string('status')->default('pending'); // pending/collected/overdue
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();

            // Indexes for scoping and query speed
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'loan_date']);
            $table->unique(['company_id', 'loan_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_finance_loans');
    }
};

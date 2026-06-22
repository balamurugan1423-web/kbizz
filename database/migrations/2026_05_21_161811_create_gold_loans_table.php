<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->foreignId('customer_id')
                  ->constrained('customers')
                  ->cascadeOnDelete();
            $table->string('loan_no', 50);
            $table->unique(['company_id', 'loan_no']);
            $table->enum('gold_type', ['jewel', 'coin', 'bar']);
            $table->decimal('gold_weight', 8, 3);          // in grams
            $table->enum('gold_purity', ['24K', '22K', '18K', '16K']);
            $table->decimal('gold_rate_per_gram', 10, 2);  // rate on pledge day
            $table->decimal('gold_value', 12, 2);          // calculated value
            $table->decimal('loan_amount', 12, 2);         // 75-80% of gold_value
            $table->decimal('interest_rate_monthly', 5, 2); // e.g. 1.5%
            $table->date('pledge_date');
            $table->date('due_date');
            $table->enum('status', [
                'active', 'closed', 'overdue', 'auctioned'
            ])->default('active');
            $table->date('auction_date')->nullable();
            $table->decimal('auction_amount', 12, 2)->nullable();
            $table->text('auction_notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_loans');
    }
};
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_loan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')
                  ->constrained('gold_loans')
                  ->cascadeOnDelete();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('principal_amount', 12, 2)->default(0);
            $table->decimal('interest_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->enum('payment_method', ['cash', 'upi', 'card', 'bank'])
                  ->default('cash');
            $table->string('receipt_no', 50);
            $table->unique(['company_id', 'receipt_no']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_loan_payments');
    }
};
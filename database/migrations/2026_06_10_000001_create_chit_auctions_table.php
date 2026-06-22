<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chit_auctions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->foreignId('chit_group_id')
                  ->constrained('chit_groups')
                  ->cascadeOnDelete();
            $table->integer('month_no');
            $table->foreignId('won_by_member_id')
                  ->nullable()
                  ->constrained('chit_members')
                  ->nullOnDelete();
            $table->decimal('bid_amount', 12, 2)->default(0);          // discount amount bid
            $table->decimal('dividend_per_member', 12, 2)->default(0);  // dividend for other members
            $table->decimal('prize_amount_paid', 12, 2)->default(0);   // actual cash paid to winner
            $table->date('payment_date')->nullable();
            $table->enum('payment_method', ['cash', 'upi', 'bank', 'cheque'])->nullable();
            $table->string('payment_reference')->nullable();
            $table->enum('status', ['pending', 'paid'])->default('pending');
            $table->timestamps();

            $table->unique(['chit_group_id', 'month_no']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chit_auctions');
    }
};

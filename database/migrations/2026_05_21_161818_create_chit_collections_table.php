<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chit_collections')) {
            return;
        }

        Schema::create('chit_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chit_group_id')
                  ->constrained('chit_groups')
                  ->cascadeOnDelete();
            $table->foreignId('chit_member_id')
                  ->constrained('chit_members')
                  ->cascadeOnDelete();
            $table->integer('month_no');            // 1, 2, 3 ... duration
            $table->decimal('amount', 12, 2);
            $table->date('paid_date')->nullable();
            $table->enum('payment_method', ['cash', 'upi', 'bank'])
                  ->nullable();
            $table->enum('status', ['paid', 'pending', 'late'])
                  ->default('pending');
            $table->decimal('late_fee', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['chit_group_id', 'month_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chit_collections');
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->foreignId('table_id')
                  ->nullable()
                  ->constrained('restaurant_tables')
                  ->nullOnDelete();
            $table->foreignId('customer_id')
                  ->nullable()
                  ->constrained('customers')
                  ->nullOnDelete();
            $table->string('order_no', 50);
            $table->unique(['company_id', 'order_no']);
            $table->timestamp('date');
            $table->decimal('total', 12, 2)->default(0);
            $table->enum('status', [
                'pending', 'preparing', 'served', 'billed', 'cancelled'
            ])->default('pending');
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
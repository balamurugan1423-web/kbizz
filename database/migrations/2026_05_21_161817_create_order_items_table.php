<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_items')) {
            return;
        }

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->cascadeOnDelete();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();
            $table->decimal('quantity', 8, 2);
            $table->decimal('price', 10, 2);   // price at time of order
            $table->text('notes')->nullable();  // "less spicy", "no onion"
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};

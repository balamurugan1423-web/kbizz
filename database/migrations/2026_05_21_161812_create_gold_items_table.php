<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')
                  ->constrained('gold_loans')
                  ->cascadeOnDelete();
            $table->string('item_name');     // e.g. "Necklace", "Ring"
            $table->decimal('weight', 8, 3); // grams
            $table->enum('purity', ['24K', '22K', '18K', '16K']);
            $table->text('description')->nullable();
            // No timestamps needed (child of loan)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_items');
    }
};
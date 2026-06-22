<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "restaurant_tables" avoids conflict with Laravel's "tables" keyword
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->string('table_no', 20);   // e.g. "T1", "Table 5"
            $table->integer('capacity')->default(4);
            $table->enum('status', ['free', 'occupied', 'reserved'])
                  ->default('free');
            $table->timestamps();

            $table->unique(['company_id', 'table_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
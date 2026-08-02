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
        Schema::create('invoice_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();
            $table->string('name');
            $table->string('module'); // sales_invoice, receipt, daily_finance, etc.
            $table->boolean('is_default')->default(false);
            $table->string('size')->default('A4'); // A4, A5, thermal_58, thermal_80
            $table->string('orientation')->default('portrait'); // portrait, landscape
            $table->json('sections'); // Configuration for all sections
            $table->string('primary_color', 7)->default('#6366F1'); // Hex code
            $table->string('font_family')->default('default'); // default, arial, times
            $table->timestamps();

            // Compound index for efficient tenant querying by module
            $table->index(['company_id', 'module']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_templates');
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', [
                'gold_loan', 'textile', 'medical',
                'restaurant', 'grocery', 'chit', 'auto'
            ]);
            $table->enum('plan', ['basic', 'standard', 'premium'])
                  ->default('basic');
            $table->string('gst_no', 20)->nullable();
            $table->string('phone', 15);
            $table->string('email')->unique();
            $table->text('address')->nullable();
            $table->string('logo')->nullable();          // file path
            $table->enum('subscription_status', [
                'trial', 'active', 'expired', 'cancelled'
            ])->default('trial');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
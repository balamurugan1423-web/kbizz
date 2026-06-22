<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('sms_enabled')->default(false)->after('logo');
            $table->string('msg91_auth_key')->nullable()->after('sms_enabled');
            $table->string('msg91_sender_id', 10)->nullable()->after('msg91_auth_key');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['sms_enabled', 'msg91_auth_key', 'msg91_sender_id']);
        });
    }
};

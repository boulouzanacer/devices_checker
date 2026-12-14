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
        Schema::table('devices', function (Blueprint $table) {
            // Informations systeme de l'appareil (colonne SYSTEM du web).
            $table->string('device_model')->nullable()->after('android_version');
            $table->string('device_manufacturer')->nullable()->after('device_model');
            $table->string('device_brand')->nullable()->after('device_manufacturer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['device_model', 'device_manufacturer', 'device_brand']);
        });
    }
};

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
            // Version du systeme Android de l'appareil (ex: "13", "14").
            $table->string('android_version')->nullable()->after('app_version');
            // Le nom de package n'est plus envoye ni affiche.
            $table->dropColumn('package_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('package_name')->nullable()->after('app_version');
            $table->dropColumn('android_version');
        });
    }
};

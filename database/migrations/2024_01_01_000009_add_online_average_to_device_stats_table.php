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
        // Colonnes servant au calcul de la moyenne des devices connectes.
        // Chaque heartbeat ajoute le nombre d'online courant a la somme et
        // incremente le compteur ; la moyenne = sum / count.
        Schema::table('device_stats', function (Blueprint $table) {
            $table->unsignedBigInteger('online_samples_sum')->default(0)->after('peak_online_at');
            $table->unsignedBigInteger('online_samples_count')->default(0)->after('online_samples_sum');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('device_stats', function (Blueprint $table) {
            $table->dropColumn(['online_samples_sum', 'online_samples_count']);
        });
    }
};

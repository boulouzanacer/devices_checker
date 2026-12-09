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
        // Serie temporelle : un point de mesure periodique (online / active /
        // absent) servant a tracer le graphe d'evolution du tableau de bord.
        Schema::create('device_stat_samples', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('online')->default(0);
            $table->unsignedInteger('active')->default(0);
            $table->unsignedInteger('absent')->default(0);
            $table->timestamp('captured_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_stat_samples');
    }
};

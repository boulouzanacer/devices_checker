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
        // Table de statistiques (une seule ligne, id = 1). Elle conserve le
        // record du plus grand nombre de devices connectes simultanement
        // ainsi que la date/heure a laquelle ce pic a ete atteint.
        Schema::create('device_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('peak_online')->default(0);
            $table->timestamp('peak_online_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_stats');
    }
};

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
        Schema::create('alarms', function (Blueprint $table) {
            $table->id();
            // Numero de serie du device a bloquer.
            $table->string('serial_number')->unique()->index();
            // Motif / commentaire de l'alarme.
            $table->text('note')->nullable();
            // Revendeur associe (facultatif).
            $table->string('revendeur')->nullable();
            // Utilisateur ayant cree l'alarme.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Le device correspondant a ete trouve et place en liste noire.
            $table->boolean('is_applied')->default(false)->index();
            // Date effective du blocage du device.
            $table->timestamp('blocked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alarms');
    }
};

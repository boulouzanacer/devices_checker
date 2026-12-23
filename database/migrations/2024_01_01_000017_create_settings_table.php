<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reglages de l'application (cle/valeur).
     *
     * Utilise notamment pour stocker la configuration Gemini (cle API,
     * modele, limites) saisie depuis la rubrique web « Gemini API », afin
     * de ne pas imposer l'edition manuelle du fichier .env.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

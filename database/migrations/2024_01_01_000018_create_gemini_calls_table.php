<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal des appels a l'API Gemini (assistant vocal terrain).
     *
     * Chaque appel est rattache au numero de serie de l'appareil
     * (device_id) : cela permet de compter les appels de la journee par
     * appareil (quota quotidien) et de suivre la duree d'audio consommee.
     */
    public function up(): void
    {
        Schema::create('gemini_calls', function (Blueprint $table) {
            $table->id();

            // Numero de serie de l'appareil emetteur (cle de regroupement).
            $table->string('device_id', 100)->index();
            $table->string('revendeur', 100)->nullable();

            // Type d'appel : "voice_chat" (conversation vocale).
            $table->string('action', 50)->default('voice_chat')->index();
            $table->string('model', 100)->nullable();

            // Duree d'audio envoyee (secondes) et nombre d'echanges.
            $table->decimal('audio_seconds', 8, 2)->default(0);
            $table->unsignedInteger('turns_count')->default(1);
            $table->unsignedInteger('items_count')->default(0);

            // Contenu : resume de la demande et appels d'outils declenches.
            $table->text('input_summary')->nullable();
            $table->longText('output_json')->nullable();

            // Consommation / performance (tokens Gemini).
            $table->unsignedInteger('tokens_input')->default(0);
            $table->unsignedInteger('tokens_output')->default(0);
            $table->unsignedInteger('tokens_total')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);

            // Resultat : "success" ou "error".
            $table->string('status', 20)->default('success')->index();
            $table->text('error_message')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gemini_calls');
    }
};

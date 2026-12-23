<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal des appels a l'API Claude.
     *
     * Chaque appel effectue depuis l'application mobile (assistant vocal
     * terrain) est trace ici, rattache au numero de serie de l'appareil
     * (device_id). Cela permet a la rubrique web « Appels Claude » de
     * compter, pour chaque numero de serie, le nombre d'appels effectues.
     */
    public function up(): void
    {
        Schema::create('claude_calls', function (Blueprint $table) {
            $table->id();

            // Numero de serie de l'appareil emetteur (cle de regroupement).
            $table->string('device_id', 100)->index();
            $table->string('revendeur', 100)->nullable();

            // Type d'appel : "voice_order" (commande/devis a la voix).
            $table->string('action', 50)->default('voice_order')->index();
            $table->string('model', 100)->nullable();

            // Contenu : texte reconnu en entree, lignes structurees en sortie.
            $table->text('input_text')->nullable();
            $table->longText('output_json')->nullable();
            $table->unsignedInteger('items_count')->default(0);

            // Consommation / performance.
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
        Schema::dropIfExists('claude_calls');
    }
};

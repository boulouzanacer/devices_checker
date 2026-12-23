<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suppression de la table claude_calls.
     *
     * L'assistant vocal terrain utilise desormais Gemini (table
     * gemini_calls) ; le journal des appels Claude n'est plus necessaire.
     */
    public function up(): void
    {
        Schema::dropIfExists('claude_calls');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Table historiquement creee par la migration
        // 2024_01_01_000016_create_claude_calls_table (supprimee) : rien a
        // recreer ici.
    }
};

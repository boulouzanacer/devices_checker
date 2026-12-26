<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Configuration de l'API Claude (Anthropic).
     * Ligne unique : la cle API n'est jamais exposee dans l'application mobile.
     */
    public function up(): void
    {
        Schema::create('claude_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->text('api_key')->nullable();
            $table->string('model')->default('claude-sonnet-4-5');
            $table->unsignedInteger('max_tokens')->default(4096);
            $table->decimal('temperature', 3, 2)->default(0);
            $table->text('system_prompt')->nullable();
            $table->unsignedInteger('monthly_quota')->default(0);
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status')->nullable();
            $table->text('last_test_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claude_settings');
    }
};

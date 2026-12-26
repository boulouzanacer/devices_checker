<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal des appels a l'API Claude.
     * Chaque appel est rattache a un numero de serie (device_id).
     */
    public function up(): void
    {
        Schema::create('claude_calls', function (Blueprint $table) {
            $table->id();
            $table->string('device_id')->nullable()->index();
            $table->string('device_name')->nullable();
            $table->string('revendeur')->nullable();
            $table->string('model')->nullable();
            $table->string('mode')->default('extract');
            $table->string('status')->default('success')->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedBigInteger('image_bytes')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('items_count')->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->text('error_message')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index(['device_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claude_calls');
    }
};

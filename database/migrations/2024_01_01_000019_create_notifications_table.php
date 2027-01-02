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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            // Type de notification (ex: alarm_blocked).
            $table->string('type')->default('alarm_blocked')->index();
            // Numero de serie du device concerne.
            $table->string('serial_number')->nullable()->index();
            // Titre et message affiches dans la cloche.
            $table->string('title');
            $table->text('message');
            // Informations complementaires (nom du device, revendeur...).
            $table->json('data')->nullable();
            // Date de lecture (null = non lue).
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

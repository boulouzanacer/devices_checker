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
        Schema::table('devices', function (Blueprint $table) {
            // Informations de configuration remontees par l'application mobile.
            $table->string('ip')->nullable()->after('device_brand');
            $table->string('db_path')->nullable()->after('ip');
            $table->boolean('synchronised_mode')->nullable()->after('db_path');
            $table->string('type_logiciel')->nullable()->after('synchronised_mode');
            $table->string('safe_event_user')->nullable()->after('type_logiciel');
            $table->string('safe_event_pass')->nullable()->after('safe_event_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'ip',
                'db_path',
                'synchronised_mode',
                'type_logiciel',
                'safe_event_user',
                'safe_event_pass',
            ]);
        });
    }
};

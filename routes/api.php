<?php

use App\Http\Controllers\Api\ApiDeviceController;
use App\Http\Controllers\Api\ClaudeVoiceController;
use App\Http\Controllers\Api\DeviceCheckController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.token')->group(function () {
    // Enregistrement / heartbeat du device (lancement, retour au premier plan
    // et heartbeat periodique tant que l'application est visible).
    Route::post('/devices/check', [DeviceCheckController::class, 'check']);

    // Signal de sortie : l'application n'est plus au premier plan.
    Route::post('/devices/disconnect', [DeviceCheckController::class, 'disconnect']);

    // Liste des devices (numero de serie, application, activation, revendeur,
    // etat). Destinee aux clients externes authentifies par token.
    Route::get('/devices', [ApiDeviceController::class, 'index']);

    // Mise a jour du champ ANOMALIE d'un device via son numero de serie.
    Route::post('/devices/anomalie', [ApiDeviceController::class, 'updateAnomalie']);

    // Assistant vocal terrain : structure une dictee en lignes de commande
    // via Claude. Le texte vient de la reconnaissance vocale de l'appareil.
    Route::post('/claude/interpret', [ClaudeVoiceController::class, 'interpret']);
});

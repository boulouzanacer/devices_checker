<?php

use App\Http\Controllers\Api\ApiDeviceController;
use App\Http\Controllers\Api\ClaudeProxyController;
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

    // Blocage / deblocage d'un device via son numero de serie.
    Route::post('/devices/block', [ApiDeviceController::class, 'block']);

    // Proxy vers l'API Claude : la cle reste cote serveur, jamais dans l'APK.
    // Extraction des donnees d'une facture (vision).
    Route::post('/claude/extract', [ClaudeProxyController::class, 'extract']);
    // Desambiguisation des lignes par rapport a des candidats locaux.
    Route::post('/claude/match', [ClaudeProxyController::class, 'match']);
});

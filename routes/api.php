<?php

use App\Http\Controllers\Api\ApiDeviceController;
use App\Http\Controllers\Api\DeviceCheckController;
use App\Http\Controllers\Api\GeminiVoiceController;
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

    // Assistant vocal terrain (Gemini) : relais de la conversation vocale.
    // Le mobile envoie l'audio + l'historique, le serveur applique le quota
    // et la duree maximale, puis relaie les reponses (texte / appels d'outils).
    Route::post('/gemini/voice-chat', [GeminiVoiceController::class, 'chat']);
});

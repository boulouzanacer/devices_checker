<?php

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlacklistController;
use App\Http\Controllers\ClaudeApiController;
use App\Http\Controllers\ClaudeCallController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\RevendeurController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/devices');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::resource('devices', DeviceController::class);
    Route::post('/devices/{device}/toggle-block', [DeviceController::class, 'toggleBlock'])->name('devices.toggle-block');

    Route::get('/revendeurs', [RevendeurController::class, 'index'])->name('revendeurs.index');

    Route::get('/historique', [HistoryController::class, 'index'])->name('history.index');

    // Liste noire : devices bloques, proteges (non supprimables).
    Route::get('/liste-noire', [BlacklistController::class, 'index'])->name('blacklist.index');

    // Statistiques : tableau de bord (chiffres cles + pic de connexions).
    Route::get('/statistiques', [StatisticsController::class, 'index'])->name('statistics.index');
    Route::get('/statistiques/series', [StatisticsController::class, 'series'])->name('statistics.series');

    // Appels Claude : assistant vocal terrain, suivi par numero de serie.
    Route::get('/appels-claude', [ClaudeCallController::class, 'index'])->name('claude-calls.index');

    Route::get('/parametres', [SettingsController::class, 'index'])->name('settings.index');

    Route::middleware('admin')->group(function () {
        Route::resource('users', UserController::class);

        // Gestion des tokens d'acces a l'API (reserve aux administrateurs).
        Route::get('/tokens', [ApiTokenController::class, 'index'])->name('tokens.index');
        Route::post('/tokens', [ApiTokenController::class, 'store'])->name('tokens.store');
        Route::post('/tokens/{token}/toggle', [ApiTokenController::class, 'toggle'])->name('tokens.toggle');
        Route::post('/tokens/{token}/regenerate', [ApiTokenController::class, 'regenerate'])->name('tokens.regenerate');
        Route::delete('/tokens/{token}', [ApiTokenController::class, 'destroy'])->name('tokens.destroy');

        // Configuration de l'API Claude (assistant vocal terrain).
        Route::get('/claude-api', [ClaudeApiController::class, 'index'])->name('claude-api.index');
        Route::post('/claude-api', [ClaudeApiController::class, 'update'])->name('claude-api.update');
        Route::post('/claude-api/test', [ClaudeApiController::class, 'test'])->name('claude-api.test');
        Route::get('/claude-api/models', [ClaudeApiController::class, 'models'])->name('claude-api.models');

        Route::post('/parametres/reinitialiser', [SettingsController::class, 'resetDatabase'])->name('settings.reset');
    });
});

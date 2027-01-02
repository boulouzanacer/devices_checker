<?php

use App\Http\Controllers\AlarmController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlacklistController;
use App\Http\Controllers\ClaudeCallController;
use App\Http\Controllers\ClaudeSettingController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\NotificationController;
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

    // Alarme : taches de blocage creees par numero de serie (sous Liste noire).
    Route::get('/alarme', [AlarmController::class, 'index'])->name('alarms.index');
    Route::post('/alarme', [AlarmController::class, 'store'])->name('alarms.store');
    Route::delete('/alarme/{alarm}', [AlarmController::class, 'destroy'])->name('alarms.destroy');

    // Notifications (cloche en en-tete).
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Statistiques : tableau de bord (chiffres cles + pic de connexions).
    Route::get('/statistiques', [StatisticsController::class, 'index'])->name('statistics.index');
    Route::get('/statistiques/series', [StatisticsController::class, 'series'])->name('statistics.series');

    Route::get('/parametres', [SettingsController::class, 'index'])->name('settings.index');

    // Journal des appels a l'API Claude (visible par tous les utilisateurs connectes).
    Route::get('/appels-claude', [ClaudeCallController::class, 'index'])->name('claude.calls');

    Route::middleware('admin')->group(function () {
        Route::resource('users', UserController::class);

        // Configuration de l'API Claude (reservee aux administrateurs).
        Route::get('/parametres/claude', [ClaudeSettingController::class, 'edit'])->name('claude.settings');
        Route::post('/parametres/claude', [ClaudeSettingController::class, 'update'])->name('claude.settings.update');
        Route::post('/parametres/claude/test', [ClaudeSettingController::class, 'test'])->name('claude.settings.test');

        // Gestion des tokens d'acces a l'API (reserve aux administrateurs).
        Route::get('/tokens', [ApiTokenController::class, 'index'])->name('tokens.index');
        Route::post('/tokens', [ApiTokenController::class, 'store'])->name('tokens.store');
        Route::post('/tokens/{token}/toggle', [ApiTokenController::class, 'toggle'])->name('tokens.toggle');
        Route::post('/tokens/{token}/regenerate', [ApiTokenController::class, 'regenerate'])->name('tokens.regenerate');
        Route::delete('/tokens/{token}', [ApiTokenController::class, 'destroy'])->name('tokens.destroy');

        Route::post('/parametres/reinitialiser', [SettingsController::class, 'resetDatabase'])->name('settings.reset');
    });
});

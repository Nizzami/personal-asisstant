<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CommandCenterController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/command-center', [CommandCenterController::class, 'index'])->name('command-center.index');
    Route::post('/command-center/chat', [CommandCenterController::class, 'storeChat'])->name('command-center.chat');
    Route::patch('/command-center/schedules/{schedule}/complete', [CommandCenterController::class, 'completeSchedule'])->name('command-center.schedules.complete');
    Route::patch('/command-center/actions/{action}/send', [CommandCenterController::class, 'sendAction'])->name('command-center.actions.send');
    Route::patch('/command-center/schedules/{schedule}', [CommandCenterController::class, 'updateSchedule'])
    ->name('command-center.schedules.update');
    Route::delete('/command-center/schedules/{schedule}', [CommandCenterController::class, 'destroySchedule'])
    ->name('command-center.schedules.destroy');
});
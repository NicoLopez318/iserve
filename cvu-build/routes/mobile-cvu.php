<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CvuFlowController;
use App\Http\Controllers\MobileCvuController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile/cvu')->name('mobile.cvu.')->group(function () {
    Route::get('/session', [MobileCvuController::class, 'session'])->middleware('throttle:60,1')->name('session');
    Route::middleware(['guest', 'throttle:5,1'])->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('login');
        Route::post('/challenge', [AuthController::class, 'challenge'])->name('challenge');
    });
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
    Route::middleware(['auth', 'verified', \App\Http\Middleware\EnsureMobileCvuStudent::class, 'throttle:60,1'])->group(function () {
        Route::get('/records', [MobileCvuController::class, 'records'])->name('records');
        Route::post('/confirm', [CvuFlowController::class, 'confirmStudent'])->middleware('throttle:5,1')->name('confirm');
        Route::post('/clock', [PortalController::class, 'clock'])->name('clock');
        Route::post('/journal', [PortalController::class, 'journal'])->name('journal');
        Route::post('/attendance/{attendance}/revise', [PortalController::class, 'reviseAttendance'])->name('attendance.revise');
    });
});

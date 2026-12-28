<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:media')->name('media.store');
    Route::get('/media/{media}/download', [MediaController::class, 'download'])
        ->whereUuid('media')->middleware(['signed', 'throttle:60,1'])->name('media.download');
});
// Portable public-file delivery when shared hosting cannot create symlinks.
Route::get('/public-media/{media}', [MediaController::class, 'publicDownload'])
    ->whereUuid('media')->middleware('throttle:60,1')->name('media.public');

<?php

use App\Http\Controllers\ImportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect('/clients'))->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/clients', [ImportController::class, 'index'])->name('clients.index');

    Route::prefix('api')->group(function () {
        Route::get('/imports', [ImportController::class, 'imports']);
        Route::post('/imports', [ImportController::class, 'store']);
        Route::get('/imports/{import}/status', [ImportController::class, 'status']);
        Route::get('/imports/{import}/clients', [ImportController::class, 'clients']);
    });
});

require __DIR__.'/auth.php';

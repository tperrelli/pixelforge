<?php

use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    
    Route::get('/generations', [GenerationController::class, 'index'])->name('generations.index');
    Route::get('/generations/create', [GenerationController::class, 'create'])->name('generations.create');
    Route::post('/generations', [GenerationController::class, 'store'])->name('generations.store');

    Route::post('/balance/add', [BalanceController::class, 'add'])->name('balance.add');

    Route::get('/admin/reports', [AdminReportController::class, 'index'])->name('admin.reports.index');
});

// Webhook
Route::post('/webhooks/pixelforge', [WebhookController::class, 'handlePixelforge']);

Route::match(['get', 'head'], '/webhooks/pixelforge', fn () => response()->json(['ok' => true]));


require __DIR__.'/settings.php';

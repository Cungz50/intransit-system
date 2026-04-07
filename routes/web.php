<?php

use App\Http\Controllers\UploadController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [UploadController::class, 'index'])->name('upload');
Route::get('/upload', function () {
    return redirect()->route('upload');
});
Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/rekap', [DashboardController::class, 'rekap'])->name('rekap');
Route::get('/rekap/export', [DashboardController::class, 'exportRekap'])->name('rekap.export');
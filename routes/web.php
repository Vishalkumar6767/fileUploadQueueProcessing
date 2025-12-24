<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImportController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/import', [ImportController::class, 'showUploadForm'])->name('import.form');
Route::post('/import', [ImportController::class, 'upload'])->name('import.upload');
Route::get('/import/status/{id}', [ImportController::class, 'status'])->name('import.status');

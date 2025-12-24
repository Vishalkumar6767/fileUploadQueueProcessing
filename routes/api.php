<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImportController;

Route::post('/import', [ImportController::class, 'upload']);
Route::get('/import/status/{id}', [ImportController::class, 'status']);

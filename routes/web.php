<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SearchApiController;




Route::get('/', [SearchApiController::class, 'index'])->name('home');
Route::post('/search', [SearchApiController::class, 'search'])->name('search');
Route::get('/export-csv', [SearchApiController::class, 'exportCsv'])->name('export-csv');

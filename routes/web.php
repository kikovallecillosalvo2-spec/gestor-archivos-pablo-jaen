<?php

use App\Http\Controllers\DocController;
use App\Http\Controllers\PhotoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/photos');

// Solo las 4 acciones que pide la práctica: index, store, update y destroy.
Route::resource('photos', PhotoController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('docs', DocController::class)->only(['index', 'store', 'update', 'destroy']);

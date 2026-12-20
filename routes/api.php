<?php

use App\Http\Controllers\Api\BookController;
use Illuminate\Support\Facades\Route;

//pozovi metodu index te klase
Route::get('/books', [BookController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('api.books.index');

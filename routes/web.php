<?php

use App\Livewire\BooksPage;
use Illuminate\Support\Facades\Route;

//pocetna stranica preusmjerava na popis knjiga
Route::redirect('/', '/books');

//javna stranica: pretraga Open Library API-ja i spremljene knjige
//books.index - ime rute za koristenje u ostatku koda
Route::get('/books', BooksPage::class)->name('books.index');
<?php

namespace App\Services;

use App\Enums\BookStatus;
use App\Models\Book;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BookService
{
    /**
     * Spremi knjigu iz rezultata Open Library pretrage.
     * Ako je knjiga vec na listi (isti ISBN ili isti naslov i autor), vrati postojecu.
     *
     * @throws ValidationException kad podaci nisu ispravni
     */
    public function saveFromSearch(array $result): Book
    {
        //podaci dolaze iz preglednika, pa ih uvijek provjeravamo prije spremanja
        $data = Validator::make($result, [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'regex:/^(\d{9}[\dX]|\d{13})$/'],
            'cover_url' => ['nullable', 'url', 'max:255', 'starts_with:https://covers.openlibrary.org/'],
        ])->validate();

        $isbn = $data['isbn'] ?? null;

        //ista knjiga može imati vise ISBN-ova (razna izdanja), zato provjeravamo i naslov + autora
        $existing = Book::query()
            ->when($isbn, fn($query) => $query->where('isbn', $isbn))
            ->orWhere(fn($query) => $query
                ->where('title', $data['title'])
                ->where('author', $data['author']))
            ->first();

        //vrati flag wasRecentlyCreated = false
        if ($existing) {
            return $existing;
        }

        //fillable - zastita od mass assignmenta - moze se popuniti samo ono sto smo naveli
        return Book::create([
            'title' => $data['title'],
            'author' => $data['author'],
            'isbn' => $isbn,
            'cover_url' => $data['cover_url'] ?? null,
            'status' => BookStatus::WantToRead,
        ]);
    }
}

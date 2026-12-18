<?php

namespace Database\Seeders;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            [
                'title' => 'The Hobbit',
                'author' => 'J.R.R. Tolkien',
                'isbn' => '9780547928227',
                'status' => BookStatus::Read,
                'rating' => 5,
                'categories' => ['Fantasy', 'Klasik'],
            ],
            [
                'title' => 'Dune',
                'author' => 'Frank Herbert',
                'isbn' => '9780441172719',
                'status' => BookStatus::Reading,
                'categories' => ['Znanstvena fantastika', 'Klasik'],
            ],
            [
                'title' => '1984',
                'author' => 'George Orwell',
                'isbn' => '9780451524935',
                'status' => BookStatus::Read,
                'rating' => 4,
                'notes' => 'Zastrašujuće aktualna.',
                'categories' => ['Klasik', 'Distopija'],
            ],
            [
                'title' => 'Sapiens',
                'author' => 'Yuval Noah Harari',
                'isbn' => '9780062316097',
                'status' => BookStatus::WantToRead,
                'categories' => ['Publicistika'],
            ],
            [
                'title' => 'Project Hail Mary',
                'author' => 'Andy Weir',
                'isbn' => '9780593135204',
                'status' => BookStatus::WantToRead,
                'categories' => ['Znanstvena fantastika'],
            ],
        ];

        foreach ($books as $data) {
            // kategorije nisu stupac u tablici books, pa ih izdvojimo
            // iako zbog fillable se svakako nebi nista poremetilo
            $categoryNames = $data['categories'];
            unset($data['categories']);

            // naslovnica s Open Library servisa, preko ISBN-a
            $data['cover_url'] = "https://covers.openlibrary.org/b/isbn/{$data['isbn']}-M.jpg";

            $book = Book::firstOrCreate(['isbn' => $data['isbn']], $data);

            $categoryIds = Category::whereIn('name', $categoryNames)->pluck('id');

            //upis u pivot tablicu
            // sync doda ono sto nedostaje, obrise visak, postojece ostavi, sigurno da je pokrenuti vise puta
            // attack uvijek dodaje retke - javila bi se greska radi istih parova kljuceva
            $book->categories()->sync($categoryIds);
        }
    }
}

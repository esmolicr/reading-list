<?php

namespace App\Models;

use App\Enums\BookStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;

class Book extends Model
{
    // fillable - sigurnosna mjera, moguć upis samo ovih polja
    // onemogućava da netko ubaci npr id
    protected $fillable = [
        'title',
        'author',
        'status',
        'rating',
        'notes',
        'cover_url',
        'isbn',
    ];

    // kod $book->status ne dobije se string nego enum
    // tada je moguce pozvati funkcije iz tog enuma
    protected function casts(): array
    {
        return [
            'status' => BookStatus::class,
            'rating' => 'integer',
        ];
    }

    // Laravel u pozadina napravi join
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    //pretraga po naslovu, autoru ili ISBN-u: Book::query()->search('dune')
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        //zagrade oko OR uvjeta, da se ostali filteri (npr. status) primijene na sve
        $query->where(function (Builder $query) use ($term) {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%");
        });
    }
}

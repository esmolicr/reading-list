<?php

namespace App\Models;

use App\Enums\BookStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
}

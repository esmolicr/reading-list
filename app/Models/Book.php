<?php

namespace App\Models;

use App\Enums\BookStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Book extends Model
{

    use LogsActivity;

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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('books')
            ->logFillable()
            ->logOnlyDirty() //DIRTY=promijenjeno
            ->dontLogEmptyChanges() //ako nista nije promijenjeno, ne zapisuj
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created' => 'Knjiga je dodana',
                'updated' => 'Knjiga je izmijenjena',
                'deleted' => 'Knjiga je obrisana',
                default => $eventName,
            });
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

    //podaci za modal s detaljima na javnoj stranici (Alpine.js ih dobije kao JavaScript objekt)
    public function toModalData(): array
    {
        return [
            'title' => $this->title,
            'author' => $this->author,
            'cover_url' => $this->cover_url,
            'status' => $this->status->getLabel(),
            'status_classes' => $this->status->badgeClasses(),
            'rating' => $this->rating,
            'isbn' => $this->isbn,
            'notes' => $this->notes,
            'categories' => $this->categories->pluck('name')->all(), //ne radi novi upit, jer su kategorije vec ucitane preko with('categories')
            'added_at' => $this->created_at?->format('d.m.Y.'),
        ];
    }
}

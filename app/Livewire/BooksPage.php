<?php

namespace App\Livewire;

use App\Exceptions\OpenLibraryException;
use App\Models\Book;
use App\Services\BookService;
use App\Services\OpenLibraryService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Moje knjige')]
class BooksPage extends Component
{
    //javna svojstva - Livewire pozove render(), 
    //uzme sva public svojstva komponente i preda ih viewu kao varijable istog imena

    //tekst koji korisnik upise u pretragu Open Libraryja
    public string $query = '';

    //rezultati pretrage (oblik iz OpenLibraryService::mapDoc)
    public array $results = [];

    //poruka za korisnika kad API nije dostupan
    public ?string $apiError = null;

    //je li pretraga vec pokrenuta (da znamo kad prikazati "Nema rezultata")
    public bool $searched = false;

    //poruka nakon spremanja, npr. ['type' => 'success', 'text' => '...']
    public ?array $notice = null;

    protected function rules(): array
    {
        return [
            'query' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }

    protected function messages(): array
    {
        return [
            'query.required' => 'Upiši naslov, autora ili ISBN.',
            'query.min' => 'Upiši barem :min znaka.',
            'query.max' => 'Upit može imati najviše :max znakova.',
        ];
    }

    public function searchBooks(OpenLibraryService $openLibrary): void
    {
        $this->validate();

        $this->reset('results', 'apiError', 'notice');

        try {
            $this->results = $openLibrary->search($this->query);
        } catch (OpenLibraryException $e) {
            $this->apiError = $e->getMessage();
        }

        $this->searched = true;
    }

    //spremanje jednog rezultata u bazu
    public function saveBook(int $index, BookService $books): void
    {
        $result = $this->results[$index] ?? null;

        if ($result === null) {
            return;
        }

        try {
            $book = $books->saveFromSearch($result);
        } catch (ValidationException) {
            $this->notice = [
                'type' => 'error',
                'text' => 'Ovu knjigu nije moguće spremiti jer podaci iz Open Libraryja nisu potpuni.',
            ];

            return;
        }

        $this->notice = $book->wasRecentlyCreated
            ? ['type' => 'success', 'text' => "„{$book->title}” je spremljena na tvoju listu."]
            : ['type' => 'info', 'text' => "„{$book->title}” je već na tvojoj listi."];
    }

    //ovo moze biti sporo za milijun knjiga - onda je moguce napraviti indeks - unutarnji pomocni alat same baze
    //baza sama automatski zapise isbn po redu, a uz njih pokazatelj na redak u tablici books
    //to bi trebala biti brza pretraga
    public function render()
    {
        //koji od prikazanih rezultata su vec u bazi (jedan upit za sve)
        $isbns = collect($this->results)->pluck('isbn')->filter()->all();

        return view('livewire.books-page', [
            'savedIsbns' => $isbns
                ? Book::whereIn('isbn', $isbns)->pluck('isbn')->all()
                : [],
        ]);
    }
}

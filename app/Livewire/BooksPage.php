<?php

namespace App\Livewire;

use App\Enums\BookStatus;
use App\Exceptions\OpenLibraryException;
use App\Models\Book;
use App\Services\BookService;
use App\Services\OpenLibraryService;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Moje knjige')]
class BooksPage extends Component
{
    use WithPagination;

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

    //pretraga spremljenih knjiga (uzivo)
    public string $search = '';

    //filter po statusu ('' = svi statusi)
    public string $status = '';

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

        //najvise 10 pretraga u minuti po korisniku (stiti Open Library i nas server)
        $limiterKey = 'open-library-search:' . request()->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, 10)) {
            $this->apiError = 'Previše pretraga u kratkom vremenu. Pokušaj ponovno za '
                . RateLimiter::availableIn($limiterKey) . ' s.';

            return;
        }

        RateLimiter::hit($limiterKey, 60); //zabiljezi pokusaj, brojac neka vrijedi 60s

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

    //lifecycle hook: Livewire ga sam pozove kad se $search promijeni
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    // Isto za filter statusa
    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status');
        $this->resetPage();
    }

    //ovo moze biti sporo za milijun knjiga - onda je moguce napraviti indeks - unutarnji pomocni alat same baze
    //baza sama automatski zapise isbn po redu, a uz njih pokazatelj na redak u tablici books
    //to bi trebala biti brza pretraga
    public function render()
    {
        //koji od prikazanih rezultata su vec u bazi (jedan upit za sve)
        $isbns = collect($this->results)->pluck('isbn')->filter()->all();

        //spremljene knjige: kategorije unaprijed (eager loading, bez N+1),
        //pretraga, filter po statusu, najnovije prve, 8 po stranici
        $books = Book::query()
            ->with('categories')
            ->search($this->search)
            ->when(
                BookStatus::tryFrom($this->status), //try jer je moguce da se s fronta podvali neki koji ne postoji
                fn($builder, $status) => $builder->where('status', $status)
            )
            ->latest('id') //najnovije, od najveceg id-a, ne uzimam time u slucaju da ih je vise spremljeno u istoj min
            ->paginate(8);

        return view('livewire.books-page', [
            'savedIsbns' => $isbns
                ? Book::whereIn('isbn', $isbns)->pluck('isbn')->all()
                : [],
            'books' => $books,
            'statuses' => BookStatus::cases(),
        ]);
    }
}

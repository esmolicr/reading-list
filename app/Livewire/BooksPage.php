<?php

namespace App\Livewire;

use App\Exceptions\OpenLibraryException;
use App\Services\OpenLibraryService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Moje knjige')]
class BooksPage extends Component
{
    //tekst koji korisnik upise u pretragu Open Libraryja
    public string $query = '';

    //rezultati pretrage (oblik iz OpenLibraryService::mapDoc)
    public array $results = [];

    //poruka za korisnika kad API nije dostupan
    public ?string $apiError = null;

    //je li pretraga vec pokrenuta (da znamo kad prikazati "Nema rezultata")
    public bool $searched = false;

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

        $this->reset('results', 'apiError');

        try {
            $this->results = $openLibrary->search($this->query);
        } catch (OpenLibraryException $e) {
            $this->apiError = $e->getMessage();
        }

        $this->searched = true;
    }

    public function render()
    {
        return view('livewire.books-page');
    }
}

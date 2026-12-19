<?php

namespace App\Livewire;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Moje knjige')]
class BooksPage extends Component
{
    public function render()
    {
        return view('livewire.books-page');
    }
}

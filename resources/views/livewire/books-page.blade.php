<div>
    {{-- Naslov stranice --}}
    <h1 class="text-2xl font-bold sm:text-3xl">Moje knjige</h1>
    <p class="mt-1 text-stone-500">
        Pretraži Open Library i spremi knjige na svoju listu.
    </p>

    {{-- Pretraga Open Library API-ja --}}
    <section class="mt-8 rounded-xl border border-stone-200 bg-white p-4 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold">Pretraži Open Library</h2>

        <form wire:submit="searchBooks" class="mt-4 flex flex-col gap-3 sm:flex-row">
            <div class="flex-1">
                <label for="query" class="sr-only">Naslov, autor ili ISBN</label>
                <input
                    id="query"
                    type="text"
                    wire:model="query"
                    placeholder="npr. Dune ili 9780441172719"
                    class="w-full rounded-lg border border-stone-300 px-4 py-2 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                @error('query')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="searchBooks"
                class="rounded-lg bg-amber-500 px-5 py-2 font-medium text-white hover:bg-amber-600 disabled:opacity-60 sm:self-start">
                <span wire:loading.remove wire:target="searchBooks">Traži</span>
                <span wire:loading wire:target="searchBooks">Tražim…</span>
            </button>
        </form>

        {{-- Poruke: greška API-ja ili nema rezultata --}}
        @if ($apiError)
        <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $apiError }}
        </div>
        @elseif ($searched && empty($results))
        <p class="mt-4 text-sm text-stone-500">
            Nema rezultata za „{{ $query }}”. Pokušaj s drugim naslovom ili ISBN-om.
        </p>
        @endif

        {{-- Poruka nakon spremanja knjige --}}
        @if ($notice)
        <div
            role="status"
            @class([ 'mt-4 rounded-lg border px-4 py-3 text-sm' , 'border-green-200 bg-green-50 text-green-700'=> $notice['type'] === 'success',
            'border-sky-200 bg-sky-50 text-sky-700' => $notice['type'] === 'info',
            'border-red-200 bg-red-50 text-red-700' => $notice['type'] === 'error',
            ])
            >
            {{ $notice['text'] }}
        </div>
        @endif

        {{-- Rezultati pretrage --}}
        @if (! empty($results))
        <div
            wire:loading.class="opacity-50"
            wire:target="searchBooks"
            class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($results as $index => $result)
            <article
                wire:key="result-{{ $result['key'] ?? $index }}"
                class="flex flex-col overflow-hidden rounded-lg border border-stone-200 bg-white">
                @if ($result['cover_url'])
                <img
                    src="{{ $result['cover_url'] }}"
                    alt="Naslovnica: {{ $result['title'] }}"
                    loading="lazy"
                    class="aspect-[2/3] w-full bg-stone-100 object-cover">
                @else
                <div class="flex aspect-[2/3] w-full items-center justify-center bg-stone-100 text-sm text-stone-400">
                    Bez naslovnice
                </div>
                @endif

                <div class="flex flex-1 flex-col p-3">
                    <h3 class="font-semibold leading-tight">{{ $result['title'] }}</h3>
                    <p class="mt-1 text-sm text-stone-500">{{ $result['author'] }}</p>
                    @if ($result['year'])
                    <p class="mt-1 text-xs text-stone-400">{{ $result['year'] }}</p>
                    @endif

                    {{-- Gumb Spremi ili oznaka da je knjiga već spremljena --}}
                    <div class="mt-auto pt-3">
                        @if ($result['isbn'] && in_array($result['isbn'], $savedIsbns))
                        <span class="flex w-full items-center justify-center rounded-lg bg-green-50 px-3 py-1.5 text-sm font-medium text-green-700">
                            Spremljeno ✓
                        </span>
                        @else
                        <button
                            type="button"
                            wire:click="saveBook({{ $index }})"
                            wire:loading.attr="disabled"
                            wire:target="saveBook({{ $index }})"
                            class="w-full rounded-lg border border-amber-500 px-3 py-1.5 text-sm font-medium text-amber-700 hover:bg-amber-50 disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveBook({{ $index }})">Spremi</span>
                            <span wire:loading wire:target="saveBook({{ $index }})">Spremam…</span>
                        </button>
                        @endif
                    </div>
                </div>

            </article>
            @endforeach
        </div>
        @endif
    </section>

    {{-- Moja lista: spremljene knjige iz baze --}}
    <section class="mt-10">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Moja lista</h2>
                <p class="text-sm text-stone-500">Ukupno knjiga: {{ $books->total() }}</p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <label for="search" class="sr-only">Pretraži spremljene knjige</label>
                <input
                    id="search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Pretraži po naslovu, autoru ili ISBN-u"
                    class="w-full rounded-lg border border-stone-300 bg-white px-4 py-2 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200 sm:w-72">

                <label for="status" class="sr-only">Filtriraj po statusu</label>
                <select
                    id="status"
                    wire:model.live="status"
                    class="rounded-lg border border-stone-300 bg-white px-4 py-2 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                    <option value="">Svi statusi</option>
                    @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption->value }}">{{ $statusOption->getLabel() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($books->isEmpty())
        {{-- Prazno stanje: nema knjiga uopće ili ništa ne odgovara filteru --}}
        <div class="mt-6 rounded-xl border border-dashed border-stone-300 bg-white p-8 text-center text-stone-500">
            @if ($search !== '' || $status !== '')
            <p>Nijedna knjiga ne odgovara pretrazi.</p>
            <button
                type="button"
                wire:click="clearFilters"
                class="mt-3 text-sm font-medium text-amber-700 hover:underline">
                Očisti filtere
            </button>
            @else
            <p>Još nemaš spremljenih knjiga. Potraži neku iznad i klikni „Spremi”.</p>
            @endif
        </div>
        @else
        <div
            wire:loading.class="opacity-50"
            wire:target="search, status"
            class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($books as $book)
            <article
                wire:key="book-{{ $book->id }}"
                class="flex flex-col overflow-hidden rounded-lg border border-stone-200 bg-white">
                @if ($book->cover_url)
                <img
                    src="{{ $book->cover_url }}"
                    alt="Naslovnica: {{ $book->title }}"
                    loading="lazy"
                    class="aspect-[2/3] w-full bg-stone-100 object-cover">
                @else
                <div class="flex aspect-[2/3] w-full items-center justify-center bg-stone-100 text-sm text-stone-400">
                    Bez naslovnice
                </div>
                @endif

                <div class="flex flex-1 flex-col gap-2 p-3">
                    <div>
                        <h3 class="font-semibold leading-tight">{{ $book->title }}</h3>
                        <p class="mt-1 text-sm text-stone-500">{{ $book->author }}</p>
                    </div>

                    {{-- Status u boji (boje iz BookStatus::badgeClasses) --}}
                    <span class="w-fit rounded-full px-2.5 py-0.5 text-xs font-medium {{ $book->status->badgeClasses() }}">
                        {{ $book->status->getLabel() }}
                    </span>

                    @if ($book->rating)
                    <p class="text-sm text-amber-500" aria-label="Ocjena {{ $book->rating }} od 5">
                        {{ str_repeat('★', $book->rating) }}<span class="text-stone-300">{{ str_repeat('★', 5 - $book->rating) }}</span>
                    </p>
                    @endif

                    {{-- Kategorije: već učitane preko with('categories'), bez novih upita --}}
                    @if ($book->categories->isNotEmpty())
                    <div class="flex flex-wrap gap-1">
                        @foreach ($book->categories as $category)
                        <span
                            wire:key="book-{{ $book->id }}-category-{{ $category->id }}"
                            class="rounded bg-stone-100 px-2 py-0.5 text-xs text-stone-600">
                            {{ $category->name }}
                        </span>
                        @endforeach
                    </div>
                    @endif
                </div>
            </article>
            @endforeach
        </div>

        {{-- Paginacija (Livewire, bez osvježavanja stranice) --}}
        <div class="mt-6">
            {{ $books->links() }}
        </div>
        @endif
    </section>
</div>
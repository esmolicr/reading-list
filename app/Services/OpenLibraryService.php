<?php

namespace App\Services;

use App\Exceptions\OpenLibraryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenLibraryService
{
    /**
     * Pretrazi Open Library po naslovu/autoru ili po ISBN-u.
     *
     * @return array<int, array{key: ?string, title: string, author: string, year: ?int, isbn: ?string, cover_url: ?string}>
     *
     * @throws OpenLibraryException kad API nije dostupan ili vrati neispravan odgovor
     */
    public function search(string $query, int $limit = 12): array //prima string pretrage
    {
        $query = trim($query); //makne razmake s pocetka i kraja

        if ($query === '') { //da uzalud ne zove api
            return [];
        }

        $isbn = $this->normalizeIsbn($query); 
        //ako je poslao isbn, trazi se po njemu inace po naslovu i autoru
        $params = $isbn ? ['isbn' => $isbn] : ['q' => $query];

        try {
            $response = Http::baseUrl(config('services.open_library.base_url'))
                ->timeout(config('services.open_library.timeout'))
                ->retry(2, 200, throw: false)
                ->acceptJson()
                ->get('/search.json', $params + [
                    'limit' => $limit,
                    //vraca samo polja koja trebamo, manji i brzi odgovor
                    'fields' => 'key,title,author_name,cover_i,isbn,first_publish_year',
                ])
                ->throw();
        } catch (ConnectionException | RequestException $e) {
            Log::warning('Open Library API nije dostupan.', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);

            throw new OpenLibraryException(
                'Open Library trenutno nije dostupan. Pokušaj ponovno za nekoliko trenutaka.',
                previous: $e, //pamti originalnu gresku za log
            );
        }

        $docs = $response->json('docs'); //podaci se nalaze unutar docs polja u jsonu

        if (! is_array($docs)) { //ako docs ne postoji ili nije lista, api je vratio nesto cudno
            throw new OpenLibraryException('Open Library je vratio neočekivan odgovor.');
        }

        return collect($docs)
            ->map(fn(array $doc) => $this->mapDoc($doc, $isbn))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Pretvori jedan zapis iz API-ja u jednostavan niz koji koristi nasa aplikacija.
     */
    private function mapDoc(array $doc, ?string $searchedIsbn): ?array
    {
        $title = trim((string) ($doc['title'] ?? ''));

        if ($title === '') {
            return null;
        }

        $isbns = $doc['isbn'] ?? [];

        $isbn = $searchedIsbn
            ?? collect($isbns)->first(fn($value) => strlen($value) === 13)
            ?? ($isbns[0] ?? null);

        return [
            'key' => $doc['key'] ?? null,
            'title' => $title,
            'author' => implode(', ', $doc['author_name'] ?? []) ?: 'Nepoznat autor',
            'year' => $doc['first_publish_year'] ?? null,
            'isbn' => $isbn,
            'cover_url' => isset($doc['cover_i'])
                ? config('services.open_library.covers_url') . "/b/id/{$doc['cover_i']}-M.jpg"
                : null,
        ];
    }

    /**
     * Ako je upit ISBN (10 ili 13 znakova, crtice i razmaci dopusteni), vrati ga ociscenog.
     */
    private function normalizeIsbn(string $query): ?string
    {
        $clean = strtoupper(str_replace(['-', ' '], '', $query));

        return preg_match('/^(\d{9}[\dX]|\d{13})$/', $clean) ? $clean : null;
    }
}

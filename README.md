# Reading List

Laravel aplikacija za vođenje osobne liste knjiga. Knjige se pretražuju u javnoj bazi Open Library i spremaju na listu, a uređivati se mogu u admin panelu.

## Funkcionalnosti

### Javna stranica /books (Livewire)

- pretraga Open Libraryja po naslovu, autoru ili ISBN-u (Http::get), s prikazom naslova, autora i naslovnice
- gumb Spremi sprema knjigu u bazu sa statusom „Želim pročitati”; knjiga koja je već na listi prepoznaje se po ISBN-u ili po naslovu i autoru, pa nema duplikata
- oznaka „Spremljeno ✓” na rezultatima koji su već na listi
- Moja lista: spremljene knjige s pretragom uživo, filterom po statusu i paginacijom (8 po stranici)
- Alpine.js: prekidač prikaza mreža (grid) / popis (pamti se u pregledniku) i modal s detaljima knjige 
- obrada grešaka API-ja: prazan upit, nema rezultata, nepoznata knjiga, API nedostupan ili prespor, neočekivan odgovor; stranica nikad ne „pukne”
- ograničenje od 10 pretraga u minuti po korisniku
- responzivno (Tailwind), sučelje na hrvatskom

### Admin panel (Filament)

- puni CRUD za knjige: popis, dodavanje, uređivanje, brisanje (i grupno brisanje)
- tablica: naslovnica, status kao badge u boji, kategorije, ocjena zvjezdicama; pretraga, sortiranje, filteri po statusu i kategoriji
- forma s validacijom, odabirom statusa, ocjenom 1–5, bilješkama i višestrukim odabirom kategorija
- Dnevnik aktivnosti: tko je, kada i što promijenio na knjizi (staro i novo)

### API

- `GET /api/books`: popis knjiga kao JSON, s pretragom, filterom po statusu i paginacijom (detalji u odjeljku [API](#api))

## Tehnologije

- PHP, verzija 8.4+
- Laravel, verzija 13
- Filament, verzija 5
- Livewire, verzija 4
- Alpine.js, verzija 3
- Tailwind CSS, verzija 4
- Vite, verzija 8
- SQLite

## Zahtjevi

- PHP 8.4 ili noviji
- Composer 2
- Node.js 22 i npm

## Pokretanje

1. Kloniraj repozitorij i uđi u mapu:

   ```bash
   git clone https://github.com/esmolicr/reading-list.git
   cd reading-list
   ```

2. Instaliraj PHP pakete (iz `composer.lock`, točne verzije):

   ```bash
   composer install
   ```

3. Napravi `.env` iz predloška i generiraj ključ aplikacije:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Na Windowsu (PowerShell) umjesto `cp` koristi `copy .env.example .env`.

4. Napravi praznu SQLite bazu, tablice i početne podatke:

   ```bash
   touch database/database.sqlite
   php artisan migrate --seed
   ```

   Na Windowsu (PowerShell) umjesto `touch` koristi `New-Item database/database.sqlite`.

5. Instaliraj frontend pakete:

   ```bash
   npm install
   ```

6. Pokreni aplikaciju (PHP server, Vite i queue u jednom terminalu):

   ```bash
   composer run dev
   ```

   Aplikacija je na http://127.0.0.1:8000 (`/` preusmjerava na `/books`). Zaustavljanje: `Ctrl+C`.

### Prijava u admin panel

- Adresa: http://127.0.0.1:8000/admin
- E-pošta: `test@example.com`
- Lozinka: `password`

### Početni podaci

`php artisan migrate --seed` puni bazu s pet knjiga (The Hobbit, Dune, 1984, Sapiens, Project Hail Mary) s različitim statusima i ocjenama te pet kategorija (Fantasy, Znanstvena fantastika, Klasik, Distopija, Publicistika).

## Struktura projekta

| Putanja | Uloga |
|---|---|
| `app/Models/Book.php`, `app/Models/Category.php` | modeli, veza many-to-many, scope `search`, activity log |
| `app/Enums/BookStatus.php` | statusi s hrvatskim oznakama i bojama |
| `app/Services/OpenLibraryService.php` | komunikacija s Open Library API-jem i obrada grešaka |
| `app/Services/BookService.php` | spremanje knjige iz rezultata: validacija i provjera duplikata |
| `app/Exceptions/OpenLibraryException.php` | greška vezana uz Open Library |
| `app/Livewire/BooksPage.php` | javna stranica: logika |
| `resources/views/livewire/books-page.blade.php` | javna stranica: izgled |
| `app/Filament/Resources/Books/` | Filament resource: `BookResource`, `Schemas/BookForm`, `Tables/BooksTable`, stranice |
| `app/Providers/Filament/AdminPanelProvider.php` | konfiguracija admin panela i pluginova |
| `app/Http/Controllers/Api/BookController.php` | API endpoint |
| `app/Http/Requests/Api/ListBooksRequest.php` | validacija parametara API-ja |
| `app/Http/Resources/BookResource.php` | oblik knjige u JSON-u |
| `config/services.php` | adresa i timeout Open Library API-ja |
| `lang/hr.json`, `lang/hr/pagination.php` | hrvatski prijevodi |
| `database/migrations`, `database/seeders` | tablice i početni podaci |

## Model podataka

| Tablica | Stupci |
|---|---|
| `books` | `title`, `author`, `status` (enum: `want_to_read` / `reading` / `read`), `rating` (1–5, nullable), `notes` (nullable), `cover_url` (nullable), `isbn` (nullable), timestamps |
| `categories` | `name`, timestamps |
| `book_category` | pivot tablica za vezu many-to-many (`book_id`, `category_id`) |
| `activity_log` | dnevnik promjena (iz paketa `spatie/laravel-activitylog`) |

Knjiga može imati više kategorija, a kategorija više knjiga (veza many-to-many preko tablice `book_category`).

Status je PHP enum (`BookStatus`) koji implementira Filamentove `HasLabel` i `HasColor`, pa se isti izvor koristi za oznake i boje statusa u adminu i na javnoj stranici.

Duplikate ISBN-a provjeravaju admin forma i `BookService`.

## Javna stranica i Open Library

Stranica je jedna Livewire komponenta (BooksPage).

### Tok pretrage

1. Korisnik upiše pojam i klikne Traži; Livewire validira upis (2–100 znakova).
2. Provjerava se ograničenje (10 pretraga u minuti po IP-u, RateLimiter).
3. OpenLibraryService prepoznaje ISBN (10 ili 13 znamenki, crtice se zanemaruju) i šalje GET /search.json s parametrom isbn ili q, uz timeout od 10 s i jedan ponovljeni pokušaj.
4. Odgovor se pretvara u jednostavan oblik (naslov, autor, godina, ISBN, URL naslovnice).
5. Rezultati se prikazuju u mreži; uz svaki je gumb Spremi ili oznaka da je knjiga već spremljena.

### Obrada grešaka

Aplikacija ne smije „puknuti” kad Open Library ne radi. Pokriveni slučajevi:

| Situacija | Što korisnik vidi | Kako je riješeno |
|---|---|---|
| prazan ili prekratak upit | poruka ispod polja | Livewire validacija (2–100 znakova), API se ne zove |
| nema rezultata / nepoznata knjiga | „Nema rezultata za …” | Open Library vrati prazan popis knjiga; poruka se prikazuje samo ako je pretraga stvarno pokrenuta |
| API nedostupan, greška 5xx, timeout, nema mreže | „Open Library trenutno nije dostupan…” | `ConnectionException` / `RequestException` uhvaćene u servisu, zapisane u log (`Log::warning`) i pretvorene u `OpenLibraryException` s porukom za korisnika |
| neočekivan oblik odgovora | „Open Library je vratio neočekivan odgovor.” | provjera sadrži li odgovor popis knjiga |
| previše pretraga | „Previše pretraga… za N s.” | `RateLimiter`, 10 pretraga u minuti |
| neispravni podaci kod spremanja | crvena poruka | `ValidationException` iz `BookService` |

Tehnički detalji greške zapisuju se u `storage/logs/laravel.log`, a korisnik dobije razumljivu poruku.

### Spremanje i duplikati

Kad korisnik klikne Spremi, knjiga se spremi u bazu sa statusom „Želim pročitati”. Prije toga provjerava se je li ta knjiga već na listi, da ne bude dva puta.

Sam ISBN nije dovoljan, jer svako izdanje knjige ima svoj ISBN. Na primjer, Open Library za The Hobbit vraća drugi ISBN od onoga u početnim podacima. Zato se provjerava ISBN ili naslov i autor zajedno.

Ako je knjiga već spremljena, ne sprema se ponovno, nego se korisniku prikaže poruka da je već na listi.

Prije spremanja podatke još jednom provjeravam (validacija u `BookService`), jer podaci o rezultatima dolaze iz preglednika i netko bi ih mogao promijeniti.

## Admin panel: kako Filament gradi sučelje

Bez Filamenta bismo za admin morali sami napraviti HTML tablicu, HTML formu, validaciju i spremanje u bazu. U Filamentu sam umjesto toga samo opisala u PHP-u što želim, a Filament je iz toga napravio stranice. Zato se kaže da je Filament server-driven UI: sučelje se gradi na serveru iz PHP koda.

Za formu sam napisala popis polja u `BookForm`. Na primjer, `TextInput::make('title')->required()` znači: polje za tekst, sprema se u stupac `title` i ne smije biti prazno. Ista forma se koristi i kad dodajem novu knjigu i kad uređujem postojeću.

Za tablicu sam u `BooksTable` napisala koje kolone želim. Kad kolonu označim kao `searchable()` ili `sortable()`, Filament sam napravi pretragu i sortiranje, pa nisam morala pisati upite u bazu.

`BookResource` sve to povezuje s modelom `Book`. Boje statusa Filament uzima iz enuma `BookStatus`.

## Paket treće strane: Activity log

Dodan je dnevnik promjena (activity log). Svaki put kad se knjiga doda, izmijeni ili obriše, to se zapiše: što se promijenilo (stara i nova vrijednost), kada i tko je to napravio. Dnevnik se vidi u admin panelu na stranici „Dnevnik aktivnosti”.

Korištena su dva paketa:

| Paket | Uloga |
|---|---|
| `spatie/laravel-activitylog` | zapisuje promjene knjiga u tablicu `activity_log` |
| `rmsramos/activitylog` | Filament plugin koji te zapise prikazuje u admin panelu |

### Composer

Composer je alat kojim se u PHP projekt dodaju gotovi paketi. Kad se pokrene `composer require ime/paketa`, Composer pronađe paket na Packagistu (javnom popisu PHP paketa), provjeri koja verzija odgovara projektu, skine ga u mapu `vendor/` zajedno sa svim paketima o kojima on ovisi i omogući da se njegove klase odmah koriste u kodu.

### composer.json i composer.lock

`composer.json` je popis paketa koje projekt treba i raspona verzija koje prihvaća, npr. `"rmsramos/activitylog": "^4.1"` znači bilo koja verzija 4.x od 4.1 nadalje.

`composer.lock` Composer piše sam i u njemu su točne verzije koje su instalirane, za sve pakete i njihove ovisnosti.

Obje datoteke idu u Git. `composer install` instalira točne verzije iz `composer.lock`, pa svi koji pokrenu projekt imaju iste verzije paketa. Mapa `vendor/` nije u Gitu jer se iz `composer.lock` uvijek može ponovno napraviti.

### Service provider i auto-discovery

Service provider je klasa preko koje se paket spoji s Laravelom. Nisam ga morala nigdje ručno dodati, jer ga Laravel sam pronađe nakon instalacije. To se zove auto-discovery. Zato je odmah radila naredba `vendor:publish`, kojom sam iz paketa kopirala migraciju za tablicu `activity_log`.

### Plugin u panel provideru

Iako je paket bio instaliran, stranica s dnevnikom se nije sama pojavila u adminu. Filament plugin se mora ručno dodati u `AdminPanelProvider`, jer aplikacija može imati više panela. Nakon što sam dodala `->plugins([...])`, u izborniku se pojavio „Dnevnik aktivnosti”.

## API

Popis knjiga dostupan je i kao JSON (za druge programe).

```
GET /api/books
```

Endpoint je javan, služi samo za čitanje i dopušta najviše 60 zahtjeva u minuti.

### Parametri

Svi parametri su neobavezni i dodaju se na kraj adrese (`?parametar=vrijednost`, više njih odvojeno s `&`).

| Parametar | Značenje | Primjer |
|---|---|---|
| `search` | pretraga po naslovu, autoru ili ISBN-u | `?search=dune` |
| `status` | samo knjige s tim statusom: `want_to_read`, `reading` ili `read` | `?status=read` |
| `per_page` | koliko knjiga na jednoj stranici, od 1 do 50 (zadano 15) | `?per_page=5` |
| `page` | koja stranica rezultata | `?page=2` |

### Kako je napravljeno

API se sastoji od tri dijela, a svaki radi jedan posao:

1. **`ListBooksRequest`** (Form Request) provjerava parametre. Ako neki nije ispravan, npr. nepostojeći status, odmah vraća grešku 422 i baza se uopće ne pita.
2. **`BookController`** dohvaća knjige iz baze: primjenjuje pretragu i filter i vraća traženu stranicu. Za pretragu koristi isti kod kao javna stranica (`search` iz modela `Book`).
3. **`BookResource`** (API Resource) određuje kako knjiga izgleda u JSON-u. Polja su navedena jedno po jedno, pa se ne može slučajno prikazati podatak koji ne bi trebao biti javan.

## Validacija i sigurnost

- javna stranica: validacija upisa (rules() + hrvatske poruke); podaci rezultata ponovno se validiraju prije spremanja jer dolaze iz preglednika; URL naslovnice smije biti samo s covers.openlibrary.org; status iz filtera prolazi kroz tryFrom
- admin: validacija u Filament formi (obavezna polja, duljine, format i jedinstvenost ISBN-a, ocjena 1–5, URL); panel je dostupan samo prijavljenima
- API: Form Request s Rule::enum i ograničenjem per_page; samo čitanje; throttle:60,1
- mass assignment: model Book ima $fillable, popis polja koja se smiju upisati. Ako netko pošalje neko drugo polje, npr. `id`, Laravel ga zanemari.
- SQL injection: upiti idu kroz Laravelove modele (Eloquent), koji upisani tekst šalju bazi odvojeno od upita, pa se ne može izvršiti kao SQL naredba
- XSS: Blade `{{ }}` i Alpine `x-text` ispisuju podatke kao običan tekst, pa se ubačeni HTML ili JavaScript ne pokreće
- ograničenja: 10 pretraga Open Libraryja u minuti (RateLimiter), 60 API zahtjeva u minuti (throttle)

## Korišteni paketi i API-ji

Paketi:

- `filament/filament` – admin panel
- `spatie/laravel-activitylog` – bilježenje promjena knjiga
- `rmsramos/activitylog` – prikaz dnevnika promjena u admin panelu
- Tailwind CSS i Vite – stilovi

Vanjski API:

- Open Library (`https://openlibrary.org`) – pretraga knjiga i naslovnice; besplatan je i ne traži API ključ

## Odluke - sažetak

- logika vanjskog API-ja i spremanja u servisima, a ne u Livewire komponenti
- vlastita iznimka OpenLibraryException, da se greške API-ja jasno razlikuju od ostalih
- pretraga Open Libraryja na gumb (ne uživo), da se ne opterećuje tuđi API; uživo se pretražuje samo vlastita baza
- provjera duplikata po ISBN-u ili naslovu i autoru, jer se ISBN razlikuje po izdanju
- status kao PHP enum, jedan izvor za oznake i boje


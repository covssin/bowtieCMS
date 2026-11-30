# bowtieCMS

Lekki starter **Astro 5 + Tailwind CSS v4 + Cockpit CMS v2.14.1** przeznaczony do szybkiego uruchamiania stron firmowych na współdzielonym hostingu (PHP + Apache) z automatyczną publikacją statyczną (SSG).

---

## Uruchomienie testowe CMS na hostingu testowym

### Wymagania hostingu testowego
* **PHP >= 8.3.0** (wymagane przez wbudowany Cockpit CMS v2.14.1)
* Rozszerzenia PHP: `pdo`, `pdo_sqlite`, `pdo_mysql` (jeśli wybierasz MySQL/MariaDB), `curl`, `fileinfo`, `gd`, `openssl`, `json`, `zip`
* Serwer **Apache** z włączonym `mod_rewrite` (`.htaccess`)
* **Baza danych (do wyboru podczas instalacji):**
  * **Pliki projektu (SQLite / MongoLite)** w `cms/storage/data/` — zero konfiguracji,
  * **MySQL / MariaDB na hostingu** — wszystkie kolekcje, użytkownicy, role i zasoby CMS zapisywane są przez wbudowany sterownik `MongoHybrid\MySQL` bezpośrednio w bazie na hostingu.

### Krok 1: Wgranie plików CMS na hosting
Wgraj cały katalog `cms/` do katalogu głównego domeny testowej (np. `public_html/cms/`).

Upewnij się, że katalogi robocze mają prawa zapisu (`0755` lub `0775`):
* `cms/config/`
* `cms/storage/data/`
* `cms/storage/cache/`
* `cms/storage/tmp/` i `cms/storage/tmp/thumbs/`
* `cms/storage/uploads/`

*(Opcjonalnie: jeśli chcesz też testować automatyczne przekierowanie ze strony głównej przed pierwszym buildem Astro, wgraj zawartość `public/.htaccess` do `public_html/.htaccess`.)*

### Krok 2: Instalacja przez kreator Kickstart
1. Otwórz w przeglądarce adres:
   `https://twoj-hosting-testowy.pl/cms/install.php`
2. Wypełnij formularz:
   * **Nazwa firmy, domena, opcjonalne logo (SVG/PNG/WebP), kolor HEX i dane kontaktowe do stopki**
   * **Konto administratora** (pełny dostęp do Cockpit CMS)
   * **Konto testowe klienta** (domyślnie zaznaczone — tworzy konto z ograniczoną rolą `klient`, która widzi tylko *Treści → Podstrony* oraz *Zasoby*)
   * **Wybór bazy danych CMS** — wybierz między bazą w plikach projektu (`SQLite`) a zewnętrzną bazą **MySQL / MariaDB** na hostingu (host, port, nazwa bazy, użytkownik, hasło i prefiks tabel)
   * **GitHub Actions** — na potrzeby testów CMS na hostingu testowym jest **opcjonalne** (możesz je zostawić puste i uzupełnić później).
3. Zatwierdź formularz. Kreator automatycznie:
   * zapisze `cms/config/config.php`,
   * utworzy konto administratora, rolę `klient`, rolę read-only `bowtie_api`, klucz API oraz startową podstronę `home`,
   * utworzy znacznik `cms/.installed` i usunie plik `cms/install.php`,
   * wyświetli gotowy blok zmiennych `.env` z wygenerowanym kluczem `COCKPIT_API_KEY`.

### Krok 3: Weryfikacja panelu i API
* **Panel administracyjny:** `https://twoj-hosting-testowy.pl/cms`
  * Zaloguj się jako administrator, a następnie sprawdź osobno logowanie na konto `klient`, aby zweryfikować ograniczone uprawnienia.
  * W kolekcji **Treści → Podstrony** znajduje się gotowy wpis `home` (pamiętaj, aby nowe strony miały stan **Published**, ponieważ REST API zwraca tylko opublikowane wpisy).
* **Test endpointu metadanych:**
  ```bash
  curl -H "api-key: TWOJ_KLUCZ_API" https://twoj-hosting-testowy.pl/cms/site-meta.php
  ```
* **Test REST API podstron:**
  ```bash
  curl -H "api-key: TWOJ_KLUCZ_API" https://twoj-hosting-testowy.pl/cms/api/content/items/pages
  ```

---

## Lokalne budowanie i podgląd frontendu Astro 5

Na komputerze z zainstalowanym **Node.js 20+**:

1. Skopiuj `.env.example` do `.env` i wklej wartości wypisane po instalacji Kickstart:
   ```env
   COCKPIT_API_URL=https://twoj-hosting-testowy.pl/cms/api
   COCKPIT_API_KEY=wklej-wygenerowany-klucz-api
   COCKPIT_ASSET_URL=https://twoj-hosting-testowy.pl/cms/storage/uploads
   BOWTIE_META_URL=https://twoj-hosting-testowy.pl/cms/site-meta.php
   ```
2. Zainstaluj zależności i uruchom serwer deweloperski lub build statyczny:
   ```bash
   npm install
   npm run dev
   # lub pełny build paczki statycznej do dist/
   npm run build
   ```
3. Zawartość wygenerowanego katalogu `dist/` możesz wgrać do `public_html/` (obok katalogu `cms/`), ręcznie lub automatycznie przez `.github/workflows/deploy.yml` po skonfigurowaniu sekretów GitHub Actions opisanych w [CONTEXT.md](CONTEXT.md).

# Reguły architektoniczne projektu bowtieCMS

Ten dokument definiuje nadrzędne zasady projektowe i architektoniczne obowiązujące podczas rozwoju i utrzymania repozytorium `bowtieCMS`.

## 1. Architektura ogólna
- **Frontend (SSG):** Astro 5 + TypeScript w katalogu `src/`. Wynikowy build (`dist/`) składa się w 100% ze statycznych plików HTML/CSS/JS publikowanych do katalogu głównego domeny klienta (`public_html/`).
- **Headless CMS:** Cockpit CMS v2 (PHP 8.2+ oraz MariaDB) umieszczony wyłącznie w podkatalogu `/cms` na hostingu klienta.
- **Brak publicznego PHP na froncie:** Strona publiczna nie może zależeć od runtime PHP w czasie żądania użytkownika — wszystkie treści muszą być pobierane w czasie budowania (`astro build`) z API Cockpita oraz `cms/site-meta.php`.

## 2. Stylowanie i ochrona designu
- **Tailwind CSS v4:** Konfiguracja odbywa się wyłącznie przez `@import "tailwindcss";`, `@plugin "@tailwindcss/typography";` oraz `@theme` w `src/styles/global.css` przy użyciu `@tailwindcss/vite`. Nie twórz pliku `tailwind.config.js`.
- **Kolor przewodni:** Token `--color-primary` (domyślnie `#467099`) jest wstrzykiwany dynamicznie w `src/layouts/BaseLayout.astro` na podstawie danych z `site-meta.php`.
- **Izolacja edycji klienta:** `Header.astro`, `Footer.astro`, `BaseLayout.astro`, style globalne i konfiguracja techniczna są zablokowane w kodzie. Rola `klient` w `cms/storage/system/roles.php` ma dostęp wyłącznie do treści kolekcji (`pages`) i zasobów (`assets`).

## 3. Przepływ danych i publikacji
- **Kickstart:** Dopóki nie istnieje plik `cms/.installed`, `public/.htaccess` przekierowuje ruch na `/cms/install.php`. Kreator po skonfigurowaniu MariaDB i zapisaniu `cms/config/config.php` tworzy `cms/.installed` i usuwa samego siebie.
- **Webhook publikacji:** `cms/config/bootstrap.php` nasłuchuje na zapis/usunięcie wpisów w Cockpit CMS i z 15-sekundowym mechanizmem debounce oraz 3-sekundowym limitem czasu wysyła zdarzenie `repository_dispatch` (`bowtie-update`) do GitHub API.
- **CI/CD:** `.github/workflows/deploy.yml` buduje paczkę statyczną Astro i wysyła `dist/` przez FTP na serwer klienta, nie naruszając katalogu `/cms/`.

## 4. Zasady dla zmian w kodzie
- Nowe sekcje stron należy zawsze definiować jednocześnie w `cms/storage/content/pages.model.php` (komponent w polu `sections`) oraz jako odpowiadający komponent Astro w `src/components/sections/` podpięty w `src/pages/index.astro` i `src/pages/[slug].astro`.
- Nie dodawaj sekretów, haseł ani tokenów do repozytorium — dane wrażliwe po instalacji muszą trafiać wyłącznie do `cms/config/config.php` (ignorowanego przez Git) oraz GitHub Actions Secrets.

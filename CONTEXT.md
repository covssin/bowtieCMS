# Kontekst i specyfikacja techniczna projektu: bowtieCMS

## 1. Geneza i cel biznesowy projektu
Projekt **bowtieCMS** powstał jako bezpieczna, bezobsługowa i bezkosztowa infrastrukturalnie alternatywa dla tradycyjnego WordPressa przy tworzeniu stron internetowych dla klientów biznesowych.

### Kluczowe problemy rozwiązywane przez projekt:
* **Eliminacja podatności na ataki:** Odejście od publicznego frontendu PHP i ekosystemu dziurawych wtyczek firm trzecich na rzecz w 100% statycznego frontendu (SSG).
* **Wykorzystanie istniejącego hostingu klienta:** Klienci korzystają z własnych, współdzielonych hostingów (PHP 8.2+ i MariaDB), na których utrzymują również pocztę e-mail — brak konieczności opłacania osobnych serwerów VPS dla każdego wdrożenia.
* **Kontrola nad układem (ochrona przed zepsuciem designu):** Zablokowanie możliwości edycji nagłówka (`Header`), stopki (`Footer`), stylów oraz konfiguracji technicznej przez nietechnicznego klienta przy jednoczesnym zachowaniu modułowej budowy podstron (układanie strony z predefiniowanych sekcji).
* **Szybki deployment (Kickstart):** Możliwość uruchomienia nowej strony z repozytorium szablonowego (`covssin/bowtieCMS`) i skonfigurowania jej przez kreator przeglądarkowy w kilka minut.

---

## 2. Architektura i stos technologiczny

| Warstwa | Technologia | Rola i umiejscowienie |
| :--- | :--- | :--- |
| **Frontend (SSG)** | **Astro 5** + **TypeScript** | Generowanie czystego HTML/CSS/JS; publikowane w katalogu głównym domeny klienta (`public_html/`). |
| **Stylowanie** | **Tailwind CSS v4** (`@tailwindcss/vite`, `@tailwindcss/typography`) | Konfiguracja przez `@theme` w `src/styles/global.css`; brak pliku `tailwind.config.js`. |
| **Headless CMS** | **Cockpit CMS v2** (PHP 8.2+) | Panel administracyjny umieszczony w podkatalogu `/cms` na hostingu klienta. |
| **Baza danych** | **MariaDB** (współdzielona na hostingu klienta) | Przechowywanie treści, użytkowników i konfiguracji Cockpit CMS. |
| **CI/CD i Hosting** | **GitHub Template Repository** + **GitHub Actions** | Automatyczne budowanie Astro po zapisie zmian w CMS i wysyłka paczki `dist/` przez FTP na hosting klienta. |

---

## 3. Struktura repozytorium (`covssin/bowtieCMS`)

```text
bowtieCMS/
├── .antigravity/
│   └── rules.md                 # Nadrzędne reguły architektoniczne dla agenta AI
├── .github/
│   └── workflows/
│       └── deploy.yml           # Pipeline CI/CD (nasłuch na repository_dispatch: bowtie-update + FTP Deploy)
├── cms/                         # Rdzeń Cockpit CMS v2 + rozszerzenia bowtieCMS
│   ├── config/
│   │   └── bootstrap.php        # Webhook wyzwalający build GitHub Actions po zapisie/usunięciu wpisu
│   ├── storage/
│   │   ├── content/
│   │   │   └── pages.model.php  # Definicja kolekcji Podstrony z modułowymi sekcjami (hero, text)
│   │   ├── system/
│   │   │   └── roles.php        # Definicja ograniczonej roli uprawnień "klient"
│   │   └── uploads/             # Przechowywanie mediów i logo witryny
│   ├── install.php              # Kreator startowy Kickstart (samousuwający się po instalacji)
│   └── site-meta.php            # Endpoint JSON wystawiający dane z Kickstartu dla Astro
├── public/
│   └── .htaccess                # Przekierowanie na /cms/install.php do czasu utworzenia cms/.installed
├── src/
│   ├── components/
│   │   ├── Header.astro         # Sztywny nagłówek (poza zasięgiem edycji klienta)
│   │   ├── Footer.astro         # Stopka zasilana metadanymi z site-meta.php
│   │   └── sections/
│   │       ├── Hero.astro       # Komponent sekcji Hero
│   │       └── TextBlock.astro  # Komponent edytora treści (stylowany klasą prose)
│   ├── layouts/
│   │   └── BaseLayout.astro     # Szablon bazowy, SEO oraz wstrzykiwanie zmiennej --color-primary
│   ├── lib/
│   │   └── cockpit.ts           # Klient REST API (fetchSiteMeta, fetchSingleton, fetchCollection, getAssetUrl)
│   ├── pages/
│   │   ├── index.astro          # Strona główna (renderuje wpis o slug === 'home')
│   │   └── [slug].astro         # Dynamiczne generowanie pozostałych podstron z kolekcji pages
│   └── styles/
│       └── global.css           # Konfiguracja Tailwind v4 i tokenów kolorystycznych (#467099)
├── astro.config.mjs             # Konfiguracja Astro 5 + Vite Tailwind v4 + remotePatterns dla obrazów
├── context.MD                   # Niniejsze podsumowanie wymagań i kontekstu projektu
└── package.json                 # Zależności projektu (astro, tailwindcss, @tailwindcss/typography)
```

---

## 4. Przepływ danych i cykl życia wdrożenia

### A. Instalacja startowa (Kickstart)
1. Administrator tworzy nowe repozytorium z szablonu `covssin/bowtieCMS`, tworzy bazę MariaDB na hostingu klienta i wgrywa pliki na serwer.
2. Pierwsze wejście na domenę klienta zostaje przechwycone przez `public/.htaccess` (brak pliku `cms/.installed`) i przekierowane do `/cms/install.php`.
3. Formularz Kickstartu zbiera: nazwę firmy, domenę, logo (SVG/PNG/WebP), kolor przewodni HEX (domyślnie `#467099`), dane kontaktowe do stopki, dane dostępowe MariaDB, konto admina oraz `github_repo` i `github_pat`.
4. Skrypt weryfikuje połączenie PDO z MariaDB, zapisuje `cms/config/config.php` wraz z wygenerowanym kluczem `bowtie_api_key`, tworzy znacznik `cms/.installed` i usuwa sam siebie (`@unlink(__FILE__)`).

### B. Edycja treści i automatyczna publikacja
1. Klient loguje się do `/cms` na konto z rolą `klient` (widzi wyłącznie *Treści → Podstrony* oraz *Zasoby*; nie ma dostępu do modeli, ustawień, API ani usuwania stron).
2. Po zapisaniu lub usunięciu treści `cms/config/bootstrap.php` (z 15-sekundowym mechanizmem debounce i limitem czasu 3s) wysyła żądanie `POST` z zdarzeniem `bowtie-update` do GitHub API.
3. GitHub Actions pobiera dane z `/cms/api` oraz `/cms/site-meta.php`, buduje statyczną witrynę (`npm run build`) i wgrywa zawartość `dist/` przez FTP do `public_html/`.

---

## 5. Sekrety wymagane w GitHub Actions (per repozytorium klienta)
* `COCKPIT_API_URL` – np. `https://domena-klienta.pl/cms/api`
* `COCKPIT_API_KEY` – klucz wygenerowany podczas instalacji Kickstart (oraz klucz Read-only z Cockpita)
* `COCKPIT_ASSET_URL` – np. `https://domena-klienta.pl/cms/storage/uploads`
* `BOWTIE_META_URL` – np. `https://domena-klienta.pl/cms/site-meta.php`
* `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR` – dane dostępowe FTP do katalogu głównego domeny klienta.

---

## 6. Kierunki dalszego rozwoju (Backlog)
* Dodanie kolejnych gotowych sekcji do `pages.model.php` i `src/components/sections/` (m.in. siatka kart oferty, sekcja FAQ, galeria zdjęć, formularz kontaktowy).
* Dodanie widżetu w panelu Cockpit CMS umożliwiającego klientowi ręczne wyzwolenie publikacji oraz podgląd statusu ostatniego wdrożenia.
* Rozbudowa reguł `cms/.htaccess` o dodatkowe utwardzenie katalogu panelu administracyjnego (blokada indeksowania `X-Robots-Tag`, ochrona plików `storage/` i `config/`).
<div align="center">
  <img src="public/favicon.svg" alt="bowtieCMS — czarna muszka smokingowa" width="84" height="84" />
  <h1>bowtieCMS</h1>
  <p>
    <strong>Nowoczesny, modułowy starter Headless CMS + SSG: Astro 5 + Tailwind CSS v4 + Cockpit CMS v2</strong><br />
    Wizualny edytor blokowy WYSIWYG z zagnieżdżaniem, konstruktor nagłówka/stopki, moduł wpisów blogowych, wielojęzyczność z tłumaczeniem AI (OpenAI / DeepL) i błyskawiczna publikacja statyczna.
  </p>

  <p>
    <img src="https://img.shields.io/badge/Astro-5.5-FF5D01?style=for-the-badge&logo=astro&logoColor=white" alt="Astro 5.5" />
    <img src="https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4" />
    <img src="https://img.shields.io/badge/Cockpit_CMS-2.14.1-467099?style=for-the-badge" alt="Cockpit CMS 2.14.1" />
    <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+" />
    <img src="https://img.shields.io/badge/SSG-Static_%26_Multilingual-10B981?style=for-the-badge" alt="Static & Multilingual" />
  </p>

  <p>
    <a href="https://bowtie-cms.vercel.app/">Podgląd Demo Live</a> •
    <a href="#-architektura-systemu">Architektura</a> •
    <a href="#-główne-moduły-i-możliwości">Moduły</a> •
    <a href="#-szybki-start-lokalnie">Szybki start</a> •
    <a href="#-wdrożenie-na-hostingu-współdzielonym">Hosting PHP + Apache</a>
  </p>
</div>

---

## ✨ Czym jest bowtieCMS?

**bowtieCMS** łączy prostotę wdrożenia klasycznego CMS-a na PHP (wystarczy hosting współdzielony lub lokalne PHP 8.3+ z bazą SQLite lub MySQL/MariaDB) z maksymalną wydajnością i bezpieczeństwem statycznego frontendu **Astro 5**. Redaktorzy pracują w przejrzystym, spolszczonym i dopasowanym kolorystycznie panelu z edytorem blokowym na żywo, a użytkownicy końcowi otrzymują czysty HTML/CSS bez ciężkiego narzutu po stronie serwera.

---

## 🧩 Główne moduły i możliwości

| Moduł / Obszar | Co oferuje |
| :--- | :--- |
| **🎨 Wizualny Edytor Blokowy (WYSIWYG)** | Edycja sekcji na żywo z podglądem Desktop / Tablet / Telefon, trybem pełnoekranowym, trybem kodu JSON oraz inspektorem stylów (kolory tła, nakładki, obrazy tła, wyrównanie, szerokości, paddingi) i mapą bloków (Outline). |
| **🧱 12 gotowych bloków z zagnieżdżaniem** | `Hero`, `Blok tekstowy`, `Obraz`, `Baner CTA`, `Kolumny / Karty`, `Formularz kontaktowy`, `Cennik`, `Statystyki KPI`, `Opinie`, `FAQ` oraz kontenery **`Grupa`** i **`Okładka`** pozwalające zagnieżdżać dowolne bloki wewnątrz. |
| **📰 Moduł Wpisów Blogowych (`/blog/settings`)** | Dedykowana kolekcja wpisów (`posts`) z obrazkiem wyróżniającym, datą publikacji, automatycznym lub ręcznym czasem czytania, SEO description oraz **możliwością zmiany nazwy typu wpisu i sluga archiwum** (np. *Wpisy blogowe*, *Aktualności*, *Poradnik*, *Case Studies*). |
| **🖌️ Konstruktor Nagłówka, Stopki i Motywu (`/theme-builder`)** | Edytor 3 wierszy nagłówka (`top`, `main`, `bottom`) i stopki z widgetami (`Logo`, `Nawigacja`, `Przycisk CTA`, `Kontakt`, `HTML`, `Social`, `Marka`, `Menu`, `Copyright`, `Przełącznik trybu`, `Przełącznik języka`), wyborem **logo i favikony witryny**, **Google Fonts**, typografii **`body` + `H1–H5`** oraz palet **trybu jasnego i ciemnego**. |
| **🌍 Tłumaczenia treści i Multi-Language (`/translations`)** | Zakładki językowe w edytorze **wpisów i podstron** (`PL`, `EN`, `DE`, dowolne inne języki), kopiowanie układu bloków oraz **automatyczne tłumaczenie 1 kliknięciem przez własny klucz API (OpenAI GPT lub DeepL)** obejmujące tytuły, opisy SEO, slugi i zagnieżdżone bloki treści. |
| **🔗 Wielojęzyczny routing Astro + SEO** | Automatyczne generowanie tras w języku głównym (`/`, `/blog/...`) oraz prefiksowanych wersji (`/en`, `/en/blog/...`), lokalizacja dat i czasu czytania, tagi `<link rel="alternate" hreflang="...">` i przełącznik języków `PL \| EN` w nagłówku. |
| **🌙 Tryb jasny / ciemny + dwujęzyczny panel CMS** | Spójny system motywów panelu CMS (PL / EN + Light / Dark bez migotania FOUC), ikona projektu w formie **muszki smokingowej** oraz dedykowana rola `klient` z ograniczonymi uprawnieniami. |
| **🚀 Kreator Kickstart & Auto-Deploy** | Przeglądarkowy instalator `cms/install.php` generujący konfigurację, klucze API, role i stronę startową `home`, z opcjonalnym webhookiem wyzwalającym build GitHub Actions (`bowtie-update`). |

---

## 🔄 Architektura systemu

```mermaid
flowchart LR
    Editor["Redaktor / Klient<br/>(Panel Cockpit CMS)"] --> Addons["Moduły bowtieCMS<br/>(Blog • ThemeBuilder • Translations)"]
    Addons --> Storage["Baza CMS<br/>(SQLite / MySQL)"]
    Addons --> AI["Tłumaczenia API<br/>(OpenAI / DeepL - klucz klienta)"]
    Storage --> API["REST API + site-meta.php"]
    API --> Astro["Astro 5 SSG Build<br/>(PL / EN / ... -> dist/)"]
    Astro --> Output["Statyczna witryna HTML + CSS<br/>(Hosting / Vercel / Apache)"]
```

---

## 🧱 Dostępne bloki edytora wizualnego

Wszystkie bloki zdefiniowane są wspólnie dla podstron (`pages`) i wpisów (`posts`) w [`cms/storage/content/sections.schema.php`](cms/storage/content/sections.schema.php):

1. **Sekcja Hero** — nagłówek H1, podtytuł, przycisk CTA, opcjonalne zdjęcie po lewej lub prawej.
2. **Blok tekstowy (WYSIWYG)** — edycja tekstu bogatego bezpośrednio w płótnie wizualnym.
3. **Obraz / Zdjęcie** — pojedyncze zdjęcie z tekstem `ALT` i podpisem.
4. **Baner CTA** — wyróżniony pasek wezwania do działania.
5. **Kolumny / Karty** — układ 2- lub 3-kolumnowy kart z linkami.
6. **Sekcja kontaktowa** — formularz i dane kontaktowe (e-mail, telefon, lokalizacja).
7. **Grupa (kontener)** — stos pionowy, wiersz flex lub siatka 2-kolumnowa z dowolnymi blokami w środku.
8. **Okładka (Cover)** — zdjęcie w tle z konfigurowalną nakładką i zagnieżdżonymi blokami.
9. **Cennik / Pakiety** — karty cenowe z listą funkcji i wyróżnieniem polecanego planu.
10. **Liczby / Statystyki (KPI)** — prezentacja kluczowych wskaźników i metryk.
11. **Opinie / Referencje** — karty z oceną gwiazdkową (1–5), cytatem i autorem.
12. **FAQ** — lista rozwijanych pytań i odpowiedzi.

---

## 🛠️ Szybki start lokalnie

### Wymagania
* **Node.js 20+**
* **PHP 8.3+** z rozszerzeniami: `pdo`, `pdo_sqlite`, `pdo_mysql`, `curl`, `fileinfo`, `gd`, `openssl`, `json`, `zip`

### 1. Uruchomienie lokalnego CMS (port `8080`)
```powershell
php -S 127.0.0.1:8080 -t cms
```
Otwórz w przeglądarce `http://127.0.0.1:8080/install.php`, przejdź przez kreator **Kickstart** i skopiuj wygenerowane zmienne środowiskowe do pliku `.env` w katalogu głównym.

### 2. Konfiguracja `.env` i uruchomienie frontendu Astro (port `4321`)
```env
COCKPIT_API_URL=http://127.0.0.1:8080/api
COCKPIT_API_KEY=wklej-wygenerowany-klucz-api
COCKPIT_ASSET_URL=http://127.0.0.1:8080/storage/uploads
BOWTIE_META_URL=http://127.0.0.1:8080/site-meta.php
```

```bash
npm install
npm run dev -- --port 4321
```

* Panel CMS: `http://127.0.0.1:8080`
* Frontend Astro: `http://127.0.0.1:4321` (wersja EN: `http://127.0.0.1:4321/en`)
* Pełny build statyczny do `dist/`:
  ```bash
  npm run build
  ```

---

## 🌐 Wdrożenie na hostingu współdzielonym

1. Wgraj katalog `cms/` na serwer PHP (np. `public_html/cms/`) i upewnij się, że katalogi `cms/config/`, `cms/storage/data/`, `cms/storage/cache/`, `cms/storage/tmp/` oraz `cms/storage/uploads/` mają prawa zapisu (`0755` / `0775`).
2. Otwórz `https://twoja-domena.pl/cms/install.php`, wybierz bazę **SQLite** lub **MySQL / MariaDB** i utwórz konta.
3. Wgraj zbudowaną paczkę statyczną z `dist/` do `public_html/` (lub skonfiguruj automatyczny deploy przez `.github/workflows/deploy.yml` po podaniu danych GitHub w instalatorze).

### Weryfikacja endpointów po instalacji
```bash
# Metadane witryny (firma, kolory, blog, układ motywu, języki)
curl -H "api-key: TWOJ_KLUCZ_API" https://twoja-domena.pl/cms/site-meta.php

# Lista podstron i wpisów blogowych
curl -H "api-key: TWOJ_KLUCZ_API" https://twoja-domena.pl/cms/api/content/items/pages
curl -H "api-key: TWOJ_KLUCZ_API" https://twoja-domena.pl/cms/api/content/items/posts
```

---

## 📁 Struktura projektu

```text
bowtieCMS/
├── cms/
│   ├── addons/
│   │   ├── Blog/              # Konfiguracja typu wpisu, archiwum i panel wpisu
│   │   ├── ThemeBuilder/      # Kreator nagłówka, stopki, logo/favikony, kolorów i fontów
│   │   └── Translations/      # Zarządzanie językami i tłumaczenie AI (OpenAI / DeepL)
│   ├── config/
│   │   ├── assets/            # Edytor blokowy WYSIWYG (field-layout.js, bowtie-block-list.js, CSS)
│   │   ├── i18n/              # Tłumaczenia interfejsu CMS (PL / EN, .po / .pot)
│   │   └── bootstrap.php      # Hooki CMS, cache modeli, motyw i pasek boczny
│   ├── storage/content/       # Modele kolekcji (pages, posts) oraz schemat bloków (sections)
│   ├── install.php            # Instalator Kickstart
│   └── site-meta.php          # Endpoint JSON z konfiguracją strony dla Astro
├── public/
│   └── favicon.svg            # Domyślna favikona (czarna muszka smokingowa)
└── src/
    ├── components/
    │   ├── Header.astro       # Dynamiczny nagłówek + przełącznik języka
    │   ├── Footer.astro       # Dynamiczna stopka wielokolumnowa
    │   ├── ThemeWidget.astro  # Renderowanie widgetów z ThemeBuilder
    │   ├── sections/          # Komponenty 12 bloków treści + zagnieżdżanie
    │   └── views/             # Widoki stron, listy wpisów i pojedynczego wpisu
    ├── layouts/
    │   └── BaseLayout.astro   # Zmienne CSS, Google Fonts, tryb ciemny i tagi hreflang
    ├── lib/
    │   └── cockpit.ts         # Klient REST API, normalizacja bloków i lokalizacja treści
    └── pages/
        ├── index.astro        # Strona główna języka domyślnego (/)
        └── [...slug].astro    # Jednolity router podstron, bloga i prefiksów językowych (/en/...)
```

---

<div align="center">
  <sub>Zbudowane w oparciu o <strong>Astro 5</strong>, <strong>Tailwind CSS v4</strong> i <strong>Cockpit CMS v2</strong> • Ikona projektu: czarna muszka smokingowa</sub>
</div>

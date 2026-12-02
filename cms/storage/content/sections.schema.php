<?php
// Wspolna definicja komponentow edytora blokowego (Strony i Wpisy blogowe)
return array (
  'hero' => 
  array (
    'label' => 'Sekcja Hero (Baner główny)',
    'info' => 'Nagłówek H1, opis wprowadzający, przycisk CTA i opcjonalne zdjęcie',
    'icon' => 'system:assets/icons/image.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek główny (H1)',
        'type' => 'text',
        'required' => true,
      ),
      1 => 
      array (
        'name' => 'subheading',
        'label' => 'Podtytuł / Opis',
        'type' => 'textarea',
        'opts' => 
        array (
          'rows' => 3,
        ),
      ),
      2 => 
      array (
        'name' => 'ctaText',
        'label' => 'Tekst przycisku (opcjonalnie)',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. Skontaktuj się z nami',
        ),
      ),
      3 => 
      array (
        'name' => 'ctaLink',
        'label' => 'Link przycisku',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. /kontakt',
        ),
      ),
      4 => 
      array (
        'name' => 'image',
        'label' => 'Zdjęcie obok tekstu',
        'type' => 'asset',
      ),
    ),
  ),
  'text' => 
  array (
    'label' => 'Blok tekstowy (Edytor wizualny)',
    'info' => 'Sformatowana treść: nagłówki, akapity, listy, linki, tabele',
    'icon' => 'system:assets/icons/wysiwyg.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'content',
        'label' => 'Treść sekcji',
        'type' => 'wysiwyg',
        'required' => true,
      ),
    ),
  ),
  'image' => 
  array (
    'label' => 'Obraz / Zdjęcie',
    'info' => 'Pojedyncze zdjęcie z podpisem i tekstem alternatywnym',
    'icon' => 'system:assets/icons/image.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'image',
        'label' => 'Plik obrazu',
        'type' => 'asset',
        'required' => true,
      ),
      1 => 
      array (
        'name' => 'alt',
        'label' => 'Tekst alternatywny (ALT)',
        'type' => 'text',
      ),
      2 => 
      array (
        'name' => 'caption',
        'label' => 'Podpis pod zdjęciem (opcjonalnie)',
        'type' => 'text',
      ),
    ),
  ),
  'cta' => 
  array (
    'label' => 'Baner CTA (Wezwanie do działania)',
    'info' => 'Wyróżniony blok z nagłówkiem, krótkim opisem i przyciskiem akcji',
    'icon' => 'system:assets/icons/link.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek banera',
        'type' => 'text',
        'required' => true,
      ),
      1 => 
      array (
        'name' => 'description',
        'label' => 'Opis zachęcający',
        'type' => 'textarea',
        'opts' => 
        array (
          'rows' => 2,
        ),
      ),
      2 => 
      array (
        'name' => 'buttonText',
        'label' => 'Tekst przycisku',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. Skontaktuj się',
        ),
      ),
      3 => 
      array (
        'name' => 'buttonLink',
        'label' => 'Link przycisku',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. /kontakt',
        ),
      ),
    ),
  ),
  'columns' => 
  array (
    'label' => 'Kolumny / Karty',
    'info' => 'Siatka 2 lub 3 kart z tytułem, opisem i opcjonalnym linkiem',
    'icon' => 'system:assets/icons/table.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek sekcji (opcjonalnie)',
        'type' => 'text',
      ),
      1 => 
      array (
        'name' => 'columnsCount',
        'label' => 'Liczba kolumn',
        'type' => 'select',
        'opts' => 
        array (
          'default' => '3',
          'options' => 
          array (
            0 => 
            array (
              'value' => '2',
              'label' => '2 kolumny',
            ),
            1 => 
            array (
              'value' => '3',
              'label' => '3 kolumny',
            ),
          ),
        ),
      ),
      2 => 
      array (
        'name' => 'items',
        'label' => 'Karty / Elementy',
        'type' => 'set',
        'multiple' => true,
        'opts' => 
        array (
          'display' => '{{ data.title || "Karta" }}',
          'fields' => 
          array (
            0 => 
            array (
              'name' => 'title',
              'label' => 'Tytuł karty',
              'type' => 'text',
              'required' => true,
            ),
            1 => 
            array (
              'name' => 'text',
              'label' => 'Opis karty',
              'type' => 'textarea',
              'opts' => 
              array (
                'rows' => 3,
              ),
            ),
            2 => 
            array (
              'name' => 'linkText',
              'label' => 'Tekst linku (opcjonalnie)',
              'type' => 'text',
            ),
            3 => 
            array (
              'name' => 'linkUrl',
              'label' => 'Adres linku',
              'type' => 'text',
            ),
          ),
        ),
      ),
    ),
  ),
  'contact' => 
  array (
    'label' => 'Sekcja kontaktowa z formularzem',
    'info' => 'Dane kontaktowe oraz formularz zapytania',
    'icon' => 'system:assets/icons/info.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek sekcji',
        'type' => 'text',
        'required' => true,
      ),
      1 => 
      array (
        'name' => 'description',
        'label' => 'Krótki opis',
        'type' => 'textarea',
        'opts' => 
        array (
          'rows' => 2,
        ),
      ),
      2 => 
      array (
        'name' => 'email',
        'label' => 'E-mail kontaktowy',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. kontakt@kmucha.pl',
        ),
      ),
      3 => 
      array (
        'name' => 'phone',
        'label' => 'Telefon',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. +48 797 455 805',
        ),
      ),
      4 => 
      array (
        'name' => 'address',
        'label' => 'Lokalizacja / Adres',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. Kraków',
        ),
      ),
      5 => 
      array (
        'name' => 'submitText',
        'label' => 'Tekst przycisku wysyłki',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'np. Wyślij wiadomość',
        ),
      ),
      6 => 
      array (
        'name' => 'formAction',
        'label' => 'Opcjonalny endpoint POST formularza',
        'type' => 'text',
        'opts' => 
        array (
          'placeholder' => 'Zostaw puste dla wysyłki przez mailto:',
        ),
      ),
    ),
  ),
  'group' => 
  array (
    'label' => 'Grupa (Kontener bloków)',
    'info' => 'Kontener grupujący zagnieżdżone bloki z własnym tłem, układem (pionowo, wiersz, siatka) i odstępem',
    'icon' => 'system:assets/icons/list-items.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'layoutMode',
        'label' => 'Układ bloków w grupie',
        'type' => 'select',
        'opts' => 
        array (
          'default' => 'stack',
          'options' => 
          array (
            0 => 
            array (
              'value' => 'stack',
              'label' => 'Pionowo (Stos)',
            ),
            1 => 
            array (
              'value' => 'row',
              'label' => 'Poziomo (Wiersz / Flex)',
            ),
            2 => 
            array (
              'value' => 'grid',
              'label' => 'Siatka 2-kolumnowa',
            ),
          ),
        ),
      ),
      1 => 
      array (
        'name' => 'gap',
        'label' => 'Odstęp między blokami',
        'type' => 'select',
        'opts' => 
        array (
          'default' => 'md',
          'options' => 
          array (
            0 => 
            array (
              'value' => 'sm',
              'label' => 'Mały odstęp',
            ),
            1 => 
            array (
              'value' => 'md',
              'label' => 'Średni odstęp',
            ),
            2 => 
            array (
              'value' => 'lg',
              'label' => 'Duży odstęp',
            ),
          ),
        ),
      ),
      2 => 
      array (
        'name' => 'radius',
        'label' => 'Zaokrąglenie narożników',
        'type' => 'select',
        'opts' => 
        array (
          'default' => 'md',
          'options' => 
          array (
            0 => 
            array (
              'value' => 'none',
              'label' => 'Ostre rogi',
            ),
            1 => 
            array (
              'value' => 'md',
              'label' => 'Zaokrąglone rogi',
            ),
            2 => 
            array (
              'value' => 'xl',
              'label' => 'Mocno zaokrąglone',
            ),
          ),
        ),
      ),
      3 => 
      array (
        'name' => 'bordered',
        'label' => 'Pokaż obramowanie kontenera',
        'type' => 'boolean',
      ),
    ),
  ),
  'cover' => 
  array (
    'label' => 'Okładka (Zdjęcie w tle + bloki)',
    'info' => 'Kontener ze zdjęciem lub kolorem w tle, nakładką przyciemniającą i zagnieżdżonymi blokami w środku',
    'icon' => 'system:assets/icons/image.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'image',
        'label' => 'Obrazek tła okładki',
        'type' => 'asset',
      ),
      1 => 
      array (
        'name' => 'overlayColor',
        'label' => 'Kolor nakładki tła',
        'type' => 'select',
        'opts' => 
        array (
          'default' => 'dark',
          'options' => 
          array (
            0 => 
            array (
              'value' => 'dark',
              'label' => 'Ciemna nakładka',
            ),
            1 => 
            array (
              'value' => 'primary',
              'label' => 'Kolor marki',
            ),
            2 => 
            array (
              'value' => 'light',
              'label' => 'Jasna nakładka',
            ),
          ),
        ),
      ),
      2 => 
      array (
        'name' => 'overlayOpacity',
        'label' => 'Krycie nakładki',
        'type' => 'select',
        'opts' => 
        array (
          'default' => '55',
          'options' => 
          array (
            0 => 
            array (
              'value' => '20',
              'label' => '20%',
            ),
            1 => 
            array (
              'value' => '40',
              'label' => '40%',
            ),
            2 => 
            array (
              'value' => '55',
              'label' => '55%',
            ),
            3 => 
            array (
              'value' => '75',
              'label' => '75%',
            ),
            4 => 
            array (
              'value' => '90',
              'label' => '90%',
            ),
          ),
        ),
      ),
      3 => 
      array (
        'name' => 'minHeight',
        'label' => 'Minimalna wysokość okładki',
        'type' => 'select',
        'opts' => 
        array (
          'default' => 'md',
          'options' => 
          array (
            0 => 
            array (
              'value' => 'sm',
              'label' => 'Kompaktowa (300px)',
            ),
            1 => 
            array (
              'value' => 'md',
              'label' => 'Standardowa (440px)',
            ),
            2 => 
            array (
              'value' => 'lg',
              'label' => 'Wysoka (580px)',
            ),
          ),
        ),
      ),
      4 => 
      array (
        'name' => 'verticalAlign',
        'label' => 'Wyrównanie treści w pionie',
        'type' => 'select',
        'opts' => 
        array (
          'default' => 'center',
          'options' => 
          array (
            0 => 
            array (
              'value' => 'start',
              'label' => 'Góra',
            ),
            1 => 
            array (
              'value' => 'center',
              'label' => 'Środek',
            ),
            2 => 
            array (
              'value' => 'end',
              'label' => 'Dół',
            ),
          ),
        ),
      ),
    ),
  ),
  'pricing' => 
  array (
    'label' => 'Cennik / Pakiety cenowe',
    'info' => 'Porównanie planów lub pakietów usług z wyróżnioną opcją i listą korzyści',
    'icon' => 'system:assets/icons/table.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek cennika',
        'type' => 'text',
      ),
      1 => 
      array (
        'name' => 'subheading',
        'label' => 'Krótki opis nad pakietami',
        'type' => 'textarea',
        'opts' => 
        array (
          'rows' => 2,
        ),
      ),
      2 => 
      array (
        'name' => 'plans',
        'label' => 'Pakiety',
        'type' => 'set',
        'multiple' => true,
        'opts' => 
        array (
          'display' => '{{ data.name || "Pakiet" }} ({{ data.price || "0 zł" }})',
          'fields' => 
          array (
            0 => 
            array (
              'name' => 'name',
              'label' => 'Nazwa pakietu',
              'type' => 'text',
              'required' => true,
            ),
            1 => 
            array (
              'name' => 'price',
              'label' => 'Cena',
              'type' => 'text',
              'required' => true,
            ),
            2 => 
            array (
              'name' => 'period',
              'label' => 'Okres / dopisek',
              'type' => 'text',
            ),
            3 => 
            array (
              'name' => 'description',
              'label' => 'Krótki opis',
              'type' => 'textarea',
              'opts' => 
              array (
                'rows' => 2,
              ),
            ),
            4 => 
            array (
              'name' => 'features',
              'label' => 'Lista funkcji (1 pozycja w linii)',
              'type' => 'textarea',
              'opts' => 
              array (
                'rows' => 4,
              ),
            ),
            5 => 
            array (
              'name' => 'ctaText',
              'label' => 'Tekst przycisku',
              'type' => 'text',
            ),
            6 => 
            array (
              'name' => 'ctaLink',
              'label' => 'Link przycisku',
              'type' => 'text',
            ),
            7 => 
            array (
              'name' => 'highlighted',
              'label' => 'Wyróżniony pakiet',
              'type' => 'boolean',
            ),
          ),
        ),
      ),
    ),
  ),
  'stats' => 
  array (
    'label' => 'Liczby / Statystyki (KPI)',
    'info' => 'Wyróżniony pasek wskaźników z dużymi liczbami i podpisami',
    'icon' => 'system:assets/icons/number.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek sekcji (opcjonalnie)',
        'type' => 'text',
      ),
      1 => 
      array (
        'name' => 'items',
        'label' => 'Wskaźniki',
        'type' => 'set',
        'multiple' => true,
        'opts' => 
        array (
          'display' => '{{ data.value || "100%" }} — {{ data.label || "Wskaźnik" }}',
          'fields' => 
          array (
            0 => 
            array (
              'name' => 'value',
              'label' => 'Wartość / Liczba',
              'type' => 'text',
              'required' => true,
            ),
            1 => 
            array (
              'name' => 'label',
              'label' => 'Etykieta',
              'type' => 'text',
              'required' => true,
            ),
            2 => 
            array (
              'name' => 'detail',
              'label' => 'Krótki opis (opcj.)',
              'type' => 'text',
            ),
          ),
        ),
      ),
    ),
  ),
  'testimonials' => 
  array (
    'label' => 'Opinie / Referencje',
    'info' => 'Karty z cytatami klientów, oceną i nazwą firmy',
    'icon' => 'system:assets/icons/users.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek sekcji',
        'type' => 'text',
      ),
      1 => 
      array (
        'name' => 'items',
        'label' => 'Opinie',
        'type' => 'set',
        'multiple' => true,
        'opts' => 
        array (
          'display' => '{{ data.author || "Klient" }}',
          'fields' => 
          array (
            0 => 
            array (
              'name' => 'quote',
              'label' => 'Treść opinii',
              'type' => 'textarea',
              'opts' => 
              array (
                'rows' => 3,
              ),
              'required' => true,
            ),
            1 => 
            array (
              'name' => 'author',
              'label' => 'Autor',
              'type' => 'text',
              'required' => true,
            ),
            2 => 
            array (
              'name' => 'role',
              'label' => 'Rola / Firma',
              'type' => 'text',
            ),
            3 => 
            array (
              'name' => 'rating',
              'label' => 'Ocena (1-5)',
              'type' => 'select',
              'opts' => 
              array (
                'default' => '5',
                'options' => 
                array (
                  0 => 
                  array (
                    'value' => '5',
                    'label' => '5 gwiazdek',
                  ),
                  1 => 
                  array (
                    'value' => '4',
                    'label' => '4 gwiazdki',
                  ),
                  2 => 
                  array (
                    'value' => '3',
                    'label' => '3 gwiazdki',
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    ),
  ),
  'faq' => 
  array (
    'label' => 'FAQ (Pytania i odpowiedzi)',
    'info' => 'Rozwijana lista najczęstszych pytań i odpowiedzi (akordeon)',
    'icon' => 'system:assets/icons/info.svg',
    'fields' => 
    array (
      0 => 
      array (
        'name' => 'heading',
        'label' => 'Nagłówek FAQ',
        'type' => 'text',
      ),
      1 => 
      array (
        'name' => 'subheading',
        'label' => 'Krótki opis (opcjonalnie)',
        'type' => 'textarea',
        'opts' => 
        array (
          'rows' => 2,
        ),
      ),
      2 => 
      array (
        'name' => 'items',
        'label' => 'Pytania i odpowiedzi',
        'type' => 'set',
        'multiple' => true,
        'opts' => 
        array (
          'display' => '{{ data.question || "Pytanie" }}',
          'fields' => 
          array (
            0 => 
            array (
              'name' => 'question',
              'label' => 'Pytanie',
              'type' => 'text',
              'required' => true,
            ),
            1 => 
            array (
              'name' => 'answer',
              'label' => 'Odpowiedź',
              'type' => 'textarea',
              'opts' => 
              array (
                'rows' => 3,
              ),
              'required' => true,
            ),
          ),
        ),
      ),
    ),
  ),
);

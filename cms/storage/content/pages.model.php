<?php
return [
  'name' => 'pages',
  'label' => 'Podstrony',
  'info' => 'Zarządzanie podstronami i sekcjami witryny',
  'type' => 'collection',
  'fields' => [
    [
      'name' => 'title',
      'label' => 'Tytuł podstrony (SEO / Nagłówek)',
      'type' => 'text',
      'required' => true,
      'opts' => [
        'placeholder' => 'np. Oferta lub Strona główna',
      ],
    ],
    [
      'name' => 'slug',
      'label' => 'Adres URL (slug)',
      'type' => 'text',
      'required' => true,
      'info' => 'Wpisz "home" dla strony głównej lub np. "oferta" dla podstrony /oferta',
      'opts' => [
        'placeholder' => 'np. oferta',
      ],
    ],
    [
      'name' => 'seoDescription',
      'label' => 'Opis meta (SEO Description)',
      'type' => 'textarea',
      'opts' => [
        'rows' => 2,
        'maxlength' => 160,
        'showCount' => true,
        'placeholder' => 'Krótki opis podstrony widoczny w wynikach Google (max 160 znaków)',
      ],
    ],
    [
      'name' => 'sections',
      'label' => 'Sekcje podstrony',
      'type' => 'layout',
      'opts' => [
        'components' => [
          'hero' => [
            'label' => 'Sekcja Hero (Baner główny)',
            'info' => 'Nagłówek H1, opis wprowadzający, przycisk CTA i opcjonalne zdjęcie',
            'icon' => 'system:assets/icons/image.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek główny (H1)',
                'type' => 'text',
                'required' => true,
              ],
              [
                'name' => 'subheading',
                'label' => 'Podtytuł / Opis',
                'type' => 'textarea',
                'opts' => ['rows' => 3],
              ],
              [
                'name' => 'ctaText',
                'label' => 'Tekst przycisku (opcjonalnie)',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. Skontaktuj się z nami'],
              ],
              [
                'name' => 'ctaLink',
                'label' => 'Link przycisku',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. /kontakt'],
              ],
              [
                'name' => 'image',
                'label' => 'Zdjęcie obok tekstu',
                'type' => 'asset',
              ],
            ],
          ],
          'text' => [
            'label' => 'Blok tekstowy (Edytor wizualny)',
            'info' => 'Sformatowana treść: nagłówki, akapity, listy, linki, tabele',
            'icon' => 'system:assets/icons/wysiwyg.svg',
            'fields' => [
              [
                'name' => 'content',
                'label' => 'Treść sekcji',
                'type' => 'wysiwyg',
                'required' => true,
              ],
            ],
          ],
          'image' => [
            'label' => 'Obraz / Zdjęcie',
            'info' => 'Pojedyncze zdjęcie z podpisem i tekstem alternatywnym',
            'icon' => 'system:assets/icons/image.svg',
            'fields' => [
              [
                'name' => 'image',
                'label' => 'Plik obrazu',
                'type' => 'asset',
                'required' => true,
              ],
              [
                'name' => 'alt',
                'label' => 'Tekst alternatywny (ALT)',
                'type' => 'text',
              ],
              [
                'name' => 'caption',
                'label' => 'Podpis pod zdjęciem (opcjonalnie)',
                'type' => 'text',
              ],
            ],
          ],
          'cta' => [
            'label' => 'Baner CTA (Wezwanie do działania)',
            'info' => 'Wyróżniony blok z nagłówkiem, krótkim opisem i przyciskiem akcji',
            'icon' => 'system:assets/icons/link.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek banera',
                'type' => 'text',
                'required' => true,
              ],
              [
                'name' => 'description',
                'label' => 'Opis zachęcający',
                'type' => 'textarea',
                'opts' => ['rows' => 2],
              ],
              [
                'name' => 'buttonText',
                'label' => 'Tekst przycisku',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. Skontaktuj się'],
              ],
              [
                'name' => 'buttonLink',
                'label' => 'Link przycisku',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. /kontakt'],
              ],
            ],
          ],
          'columns' => [
            'label' => 'Kolumny / Karty',
            'info' => 'Siatka 2 lub 3 kart z tytułem, opisem i opcjonalnym linkiem',
            'icon' => 'system:assets/icons/table.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek sekcji (opcjonalnie)',
                'type' => 'text',
              ],
              [
                'name' => 'columnsCount',
                'label' => 'Liczba kolumn',
                'type' => 'select',
                'opts' => [
                  'default' => '3',
                  'options' => [
                    ['value' => '2', 'label' => '2 kolumny'],
                    ['value' => '3', 'label' => '3 kolumny'],
                  ],
                ],
              ],
              [
                'name' => 'items',
                'label' => 'Karty / Elementy',
                'type' => 'set',
                'multiple' => true,
                'opts' => [
                  'display' => '{{ data.title || "Karta" }}',
                  'fields' => [
                    [
                      'name' => 'title',
                      'label' => 'Tytuł karty',
                      'type' => 'text',
                      'required' => true,
                    ],
                    [
                      'name' => 'text',
                      'label' => 'Opis karty',
                      'type' => 'textarea',
                      'opts' => ['rows' => 3],
                    ],
                    [
                      'name' => 'linkText',
                      'label' => 'Tekst linku (opcjonalnie)',
                      'type' => 'text',
                    ],
                    [
                      'name' => 'linkUrl',
                      'label' => 'Adres linku',
                      'type' => 'text',
                    ],
                  ],
                ],
              ],
            ],
          ],
          'contact' => [
            'label' => 'Sekcja kontaktowa z formularzem',
            'info' => 'Dane kontaktowe oraz formularz zapytania',
            'icon' => 'system:assets/icons/info.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek sekcji',
                'type' => 'text',
                'required' => true,
              ],
              [
                'name' => 'description',
                'label' => 'Krótki opis',
                'type' => 'textarea',
                'opts' => ['rows' => 2],
              ],
              [
                'name' => 'email',
                'label' => 'E-mail kontaktowy',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. kontakt@kmucha.pl'],
              ],
              [
                'name' => 'phone',
                'label' => 'Telefon',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. +48 797 455 805'],
              ],
              [
                'name' => 'address',
                'label' => 'Lokalizacja / Adres',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. Kraków'],
              ],
              [
                'name' => 'submitText',
                'label' => 'Tekst przycisku wysyłki',
                'type' => 'text',
                'opts' => ['placeholder' => 'np. Wyślij wiadomość'],
              ],
              [
                'name' => 'formAction',
                'label' => 'Opcjonalny endpoint POST formularza',
                'type' => 'text',
                'opts' => ['placeholder' => 'Zostaw puste dla wysyłki przez mailto:'],
              ],
            ],
          ],
          'group' => [
            'label' => 'Grupa (Kontener bloków)',
            'info' => 'Kontener grupujący zagnieżdżone bloki z własnym tłem, układem (pionowo, wiersz, siatka) i odstępem',
            'icon' => 'system:assets/icons/list-items.svg',
            'fields' => [
              [
                'name' => 'layoutMode',
                'label' => 'Układ bloków w grupie',
                'type' => 'select',
                'opts' => [
                  'default' => 'stack',
                  'options' => [
                    ['value' => 'stack', 'label' => 'Pionowo (Stos)'],
                    ['value' => 'row', 'label' => 'Poziomo (Wiersz / Flex)'],
                    ['value' => 'grid', 'label' => 'Siatka 2-kolumnowa'],
                  ],
                ],
              ],
              [
                'name' => 'gap',
                'label' => 'Odstęp między blokami',
                'type' => 'select',
                'opts' => [
                  'default' => 'md',
                  'options' => [
                    ['value' => 'sm', 'label' => 'Mały odstęp'],
                    ['value' => 'md', 'label' => 'Średni odstęp'],
                    ['value' => 'lg', 'label' => 'Duży odstęp'],
                  ],
                ],
              ],
              [
                'name' => 'radius',
                'label' => 'Zaokrąglenie narożników',
                'type' => 'select',
                'opts' => [
                  'default' => 'md',
                  'options' => [
                    ['value' => 'none', 'label' => 'Ostre rogi'],
                    ['value' => 'md', 'label' => 'Zaokrąglone rogi'],
                    ['value' => 'xl', 'label' => 'Mocno zaokrąglone'],
                  ],
                ],
              ],
              [
                'name' => 'bordered',
                'label' => 'Pokaż obramowanie kontenera',
                'type' => 'boolean',
              ],
            ],
          ],
          'cover' => [
            'label' => 'Okładka (Zdjęcie w tle + bloki)',
            'info' => 'Kontener ze zdjęciem lub kolorem w tle, nakładką przyciemniającą i zagnieżdżonymi blokami w środku',
            'icon' => 'system:assets/icons/image.svg',
            'fields' => [
              [
                'name' => 'image',
                'label' => 'Obrazek tła okładki',
                'type' => 'asset',
              ],
              [
                'name' => 'overlayColor',
                'label' => 'Kolor nakładki tła',
                'type' => 'select',
                'opts' => [
                  'default' => 'dark',
                  'options' => [
                    ['value' => 'dark', 'label' => 'Ciemna nakładka'],
                    ['value' => 'primary', 'label' => 'Kolor marki'],
                    ['value' => 'light', 'label' => 'Jasna nakładka'],
                  ],
                ],
              ],
              [
                'name' => 'overlayOpacity',
                'label' => 'Krycie nakładki',
                'type' => 'select',
                'opts' => [
                  'default' => '55',
                  'options' => [
                    ['value' => '20', 'label' => '20%'],
                    ['value' => '40', 'label' => '40%'],
                    ['value' => '55', 'label' => '55%'],
                    ['value' => '75', 'label' => '75%'],
                    ['value' => '90', 'label' => '90%'],
                  ],
                ],
              ],
              [
                'name' => 'minHeight',
                'label' => 'Minimalna wysokość okładki',
                'type' => 'select',
                'opts' => [
                  'default' => 'md',
                  'options' => [
                    ['value' => 'sm', 'label' => 'Kompaktowa (300px)'],
                    ['value' => 'md', 'label' => 'Standardowa (440px)'],
                    ['value' => 'lg', 'label' => 'Wysoka (580px)'],
                  ],
                ],
              ],
              [
                'name' => 'verticalAlign',
                'label' => 'Wyrównanie treści w pionie',
                'type' => 'select',
                'opts' => [
                  'default' => 'center',
                  'options' => [
                    ['value' => 'start', 'label' => 'Góra'],
                    ['value' => 'center', 'label' => 'Środek'],
                    ['value' => 'end', 'label' => 'Dół'],
                  ],
                ],
              ],
            ],
          ],
          'pricing' => [
            'label' => 'Cennik / Pakiety cenowe',
            'info' => 'Porównanie planów lub pakietów usług z wyróżnioną opcją i listą korzyści',
            'icon' => 'system:assets/icons/table.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek cennika',
                'type' => 'text',
              ],
              [
                'name' => 'subheading',
                'label' => 'Krótki opis nad pakietami',
                'type' => 'textarea',
                'opts' => ['rows' => 2],
              ],
              [
                'name' => 'plans',
                'label' => 'Pakiety',
                'type' => 'set',
                'multiple' => true,
                'opts' => [
                  'display' => '{{ data.name || "Pakiet" }} ({{ data.price || "0 zł" }})',
                  'fields' => [
                    ['name' => 'name', 'label' => 'Nazwa pakietu', 'type' => 'text', 'required' => true],
                    ['name' => 'price', 'label' => 'Cena', 'type' => 'text', 'required' => true],
                    ['name' => 'period', 'label' => 'Okres / dopisek', 'type' => 'text'],
                    ['name' => 'description', 'label' => 'Krótki opis', 'type' => 'textarea', 'opts' => ['rows' => 2]],
                    ['name' => 'features', 'label' => 'Lista funkcji (1 pozycja w linii)', 'type' => 'textarea', 'opts' => ['rows' => 4]],
                    ['name' => 'ctaText', 'label' => 'Tekst przycisku', 'type' => 'text'],
                    ['name' => 'ctaLink', 'label' => 'Link przycisku', 'type' => 'text'],
                    ['name' => 'highlighted', 'label' => 'Wyróżniony pakiet', 'type' => 'boolean'],
                  ],
                ],
              ],
            ],
          ],
          'stats' => [
            'label' => 'Liczby / Statystyki (KPI)',
            'info' => 'Wyróżniony pasek wskaźników z dużymi liczbami i podpisami',
            'icon' => 'system:assets/icons/number.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek sekcji (opcjonalnie)',
                'type' => 'text',
              ],
              [
                'name' => 'items',
                'label' => 'Wskaźniki',
                'type' => 'set',
                'multiple' => true,
                'opts' => [
                  'display' => '{{ data.value || "100%" }} — {{ data.label || "Wskaźnik" }}',
                  'fields' => [
                    ['name' => 'value', 'label' => 'Wartość / Liczba', 'type' => 'text', 'required' => true],
                    ['name' => 'label', 'label' => 'Etykieta', 'type' => 'text', 'required' => true],
                    ['name' => 'detail', 'label' => 'Krótki opis (opcj.)', 'type' => 'text'],
                  ],
                ],
              ],
            ],
          ],
          'testimonials' => [
            'label' => 'Opinie / Referencje',
            'info' => 'Karty z cytatami klientów, oceną i nazwą firmy',
            'icon' => 'system:assets/icons/users.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek sekcji',
                'type' => 'text',
              ],
              [
                'name' => 'items',
                'label' => 'Opinie',
                'type' => 'set',
                'multiple' => true,
                'opts' => [
                  'display' => '{{ data.author || "Klient" }}',
                  'fields' => [
                    ['name' => 'quote', 'label' => 'Treść opinii', 'type' => 'textarea', 'opts' => ['rows' => 3], 'required' => true],
                    ['name' => 'author', 'label' => 'Autor', 'type' => 'text', 'required' => true],
                    ['name' => 'role', 'label' => 'Rola / Firma', 'type' => 'text'],
                    [
                      'name' => 'rating',
                      'label' => 'Ocena (1-5)',
                      'type' => 'select',
                      'opts' => [
                        'default' => '5',
                        'options' => [
                          ['value' => '5', 'label' => '5 gwiazdek'],
                          ['value' => '4', 'label' => '4 gwiazdki'],
                          ['value' => '3', 'label' => '3 gwiazdki'],
                        ],
                      ],
                    ],
                  ],
                ],
              ],
            ],
          ],
          'faq' => [
            'label' => 'FAQ (Pytania i odpowiedzi)',
            'info' => 'Rozwijana lista najczęstszych pytań i odpowiedzi (akordeon)',
            'icon' => 'system:assets/icons/info.svg',
            'fields' => [
              [
                'name' => 'heading',
                'label' => 'Nagłówek FAQ',
                'type' => 'text',
              ],
              [
                'name' => 'subheading',
                'label' => 'Krótki opis (opcjonalnie)',
                'type' => 'textarea',
                'opts' => ['rows' => 2],
              ],
              [
                'name' => 'items',
                'label' => 'Pytania i odpowiedzi',
                'type' => 'set',
                'multiple' => true,
                'opts' => [
                  'display' => '{{ data.question || "Pytanie" }}',
                  'fields' => [
                    ['name' => 'question', 'label' => 'Pytanie', 'type' => 'text', 'required' => true],
                    ['name' => 'answer', 'label' => 'Odpowiedź', 'type' => 'textarea', 'opts' => ['rows' => 3], 'required' => true],
                  ],
                ],
              ],
            ],
          ],
        ],
      ],
    ],
  ],
  'preview' => [],
  'group' => 'Treści',
  'meta' => [
    'revisions' => true,
  ],
  '_created' => 1732900000,
  '_modified' => 1732900000,
];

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
            'icon' => 'system:assets',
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
            'icon' => 'system:text',
            'fields' => [
              [
                'name' => 'content',
                'label' => 'Treść sekcji',
                'type' => 'wysiwyg',
                'required' => true,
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
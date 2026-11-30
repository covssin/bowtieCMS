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
        'components' => require __DIR__ . '/sections.schema.php',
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

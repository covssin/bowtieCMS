<?php
$blogSettingsFile = dirname(__DIR__) . '/data/blog.settings.php';
$blogSettings = is_file($blogSettingsFile) ? @include($blogSettingsFile) : [];
$postTypeLabel = (is_array($blogSettings) && !empty($blogSettings['type_name']))
  ? (string) $blogSettings['type_name']
  : 'Wpisy blogowe';

return [
  'name' => 'posts',
  'label' => $postTypeLabel,
  'info' => 'Zarządzanie wpisami blogowymi z edytorem blokowym, datą, czasem czytania i obrazkiem wyróżniającym',
  'type' => 'collection',
  'icon' => 'blog:icon.svg',
  'fields' => [
    [
      'name' => 'title',
      'label' => 'Tytuł wpisu (SEO / Nagłówek)',
      'type' => 'text',
      'required' => true,
      'opts' => [
        'placeholder' => 'np. Jak zaprojektować szybki serwis firmowy',
      ],
    ],
    [
      'name' => 'slug',
      'label' => 'Adres URL (slug)',
      'type' => 'text',
      'required' => true,
      'info' => 'Unikalny fragment URL wpisu, np. "szybki-serwis-astro"',
      'opts' => [
        'placeholder' => 'np. szybki-serwis-astro',
      ],
    ],
    [
      'name' => 'featuredImage',
      'label' => 'Obrazek wyróżniający',
      'type' => 'asset',
      'opts' => [
        'filter' => ['type' => 'image'],
      ],
    ],
    [
      'name' => 'publishedAt',
      'label' => 'Data dodania wpisu',
      'type' => 'date',
      'info' => 'Format RRRR-MM-DD (puste pole uzupełnia się automatycznie bieżącą datą)',
    ],
    [
      'name' => 'readingTime',
      'label' => 'Orientacyjny czas czytania',
      'type' => 'text',
      'opts' => [
        'placeholder' => 'Auto (wyliczane z treści) lub np. 5 min',
      ],
    ],
    [
      'name' => 'seoDescription',
      'label' => 'Zajawka / Opis meta (SEO Description)',
      'type' => 'textarea',
      'opts' => [
        'rows' => 2,
        'maxlength' => 240,
        'showCount' => true,
        'placeholder' => 'Krótki opis wyświetlany na liście wpisów i w wynikach Google',
      ],
    ],
    [
      'name' => 'sections',
      'label' => 'Treść wpisu (Edytor blokowy)',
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
  '_created' => 1732900100,
  '_modified' => 1732900100,
];

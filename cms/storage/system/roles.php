<?php
return [
  'klient' => [
    'name' => 'Klient',
    'info' => 'Ograniczony dostęp wyłącznie do edycji podstron i wgrywania zdjęć',
    'permissions' => [
      'app/admin' => false,
      'app/users/manage' => false,
      'app/roles/manage' => false,
      'app/api/manage' => false,
      'app/webhooks/manage' => false,
      'app/settings/manage' => false,
      'app/logs/view' => false,
      'assets/upload' => true,
      'assets/edit' => true,
      'assets/delete' => false,
      'assets/folders/create' => true,
      'assets/folders/delete' => false,
      'content/models/manage' => false,
      'content/pages/read' => true,
      'content/pages/create' => true,
      'content/pages/update' => true,
      'content/pages/publish' => true,
      'content/pages/delete' => false,
    ],
  ],
];
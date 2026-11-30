<?php
/**
 * bowtieCMS — Kreator startowy Kickstart (samousuwajacy sie po instalacji).
 * Konfiguruje Cockpit CMS v2.14.1, role, klucz API, uzytkownika admina/klienta
 * oraz opcjonalna integracje MariaDB i GitHub Actions.
 */

declare(strict_types=1);

session_start();

$cmsBasePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/cms/install.php')), '/');
if ($cmsBasePath === '') {
    $cmsBasePath = '/';
}

$installedMarker = __DIR__ . '/.installed';
if (is_file($installedMarker)) {
    http_response_code(403);
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><title>bowtieCMS</title></head><body><h1>Instalacja zostala juz zakonczona.</h1><p><a href="' . h($cmsBasePath) . '">Przejdz do panelu CMS</a></p></body></html>';
    exit;
}

if (empty($_SESSION['kickstart_csrf'])) {
    $_SESSION['kickstart_csrf'] = bin2hex(random_bytes(32));
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitizeSvg(string $svgContent): string
{
    $clean = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $svgContent) ?? '';
    $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? '';
    $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? '';
    return $clean;
}

function isDirWritable(string $dir): bool
{
    if (!is_dir($dir)) {
        return false;
    }
    if (is_writable($dir)) {
        return true;
    }
    $probe = $dir . '/.write_probe_' . bin2hex(random_bytes(4));
    if (@file_put_contents($probe, '1') !== false) {
        @unlink($probe);
        return true;
    }
    return false;
}

function ensureStorageDir(string $relativePath): bool
{
    $dir = __DIR__ . '/storage' . $relativePath;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    if ($relativePath === '/data' && !is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "deny from all\n");
    }
    return isDirWritable($dir);
}

$hasPdoSqlite = extension_loaded('pdo') && extension_loaded('pdo_sqlite');
$hasPdoMysql = extension_loaded('pdo') && extension_loaded('pdo_mysql');

$envChecks = [
    'Wersja PHP >= 8.3.0 (wymagana przez Cockpit CMS v2.14.1)' => version_compare(PHP_VERSION, '8.3.0', '>='),
    'Rozszerzenie PDO + pdo_sqlite' => $hasPdoSqlite,
    'Rozszerzenie curl' => extension_loaded('curl'),
    'Rozszerzenie fileinfo' => extension_loaded('fileinfo'),
    'Rozszerzenie gd' => extension_loaded('gd'),
    'Rozszerzenie openssl' => extension_loaded('openssl'),
    'Zapisywalny katalog cms/config/' => isDirWritable(__DIR__ . '/config'),
    'Zapisywalny katalog cms/storage/data/' => ensureStorageDir('/data'),
    'Zapisywalny katalog cms/storage/cache/' => ensureStorageDir('/cache'),
    'Zapisywalny katalog cms/storage/tmp/thumbs/' => ensureStorageDir('/tmp/thumbs'),
    'Zapisywalny katalog cms/storage/uploads/' => ensureStorageDir('/uploads'),
];

$failedChecks = [];
foreach ($envChecks as $label => $passed) {
    if (!$passed) {
        $failedChecks[] = $label;
    }
}

$detectedScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$detectedHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$defaultDomain = $detectedScheme . '://' . $detectedHost;

$errors = [];
$completed = false;
$generatedApiKey = '';

$values = [
    'company_name' => 'Firma Testowa',
    'domain' => $defaultDomain,
    'primary_color' => '#467099',
    'contact_email' => '',
    'contact_phone' => '',
    'contact_address' => '',
    'db_type' => 'sqlite',
    'db_host' => 'localhost',
    'db_port' => '3306',
    'db_name' => '',
    'db_user' => '',
    'db_prefix' => 'bowtie_',
    'admin_user' => 'admin',
    'admin_email' => '',
    'create_client_user' => '1',
    'client_user' => 'klient',
    'client_email' => '',
    'github_repo' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $failedChecks === []) {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['kickstart_csrf'], $csrf)) {
        $errors[] = 'Nieprawidlowy token bezpieczenstwa (CSRF). Odswiez strone i sprobuj ponownie.';
    }

    foreach ($values as $key => $default) {
        if ($key === 'create_client_user') {
            $values[$key] = isset($_POST[$key]) ? '1' : '0';
        } elseif ($key === 'db_type') {
            $rawType = strtolower(trim((string) ($_POST['db_type'] ?? 'sqlite')));
            $values['db_type'] = in_array($rawType, ['sqlite', 'mysql'], true) ? $rawType : 'sqlite';
        } else {
            $values[$key] = trim((string) ($_POST[$key] ?? $default));
        }
    }

    $dbPass = (string) ($_POST['db_pass'] ?? '');
    $adminPass = (string) ($_POST['admin_password'] ?? '');
    $clientPass = (string) ($_POST['client_password'] ?? '');
    $githubPat = trim((string) ($_POST['github_pat'] ?? ''));

    if ($values['company_name'] === '') {
        $errors[] = 'Nazwa firmy jest wymagana.';
    }

    if ($values['domain'] === '' || filter_var($values['domain'], FILTER_VALIDATE_URL) === false) {
        $errors[] = 'Podaj poprawny adres domeny z protokolem (np. https://twojadomena.pl).';
    } else {
        $values['domain'] = rtrim($values['domain'], '/');
    }

    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $values['primary_color'])) {
        $errors[] = 'Kolor przewodni musi miec format HEX (np. #467099).';
    }

    if ($values['contact_email'] !== '' && filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Podaj poprawny adres e-mail kontaktowy do stopki.';
    }

    if ($values['db_type'] === 'mysql') {
        if (!$hasPdoMysql) {
            $errors[] = 'Wybrano MySQL/MariaDB, ale serwer PHP nie ma zaladowanego rozszerzenia pdo_mysql.';
        }
        $dbPort = (int) $values['db_port'];
        if ($values['db_host'] === '' || $values['db_name'] === '' || $values['db_user'] === '') {
            $errors[] = 'Dla bazy MySQL/MariaDB wymagane sa pola: host, nazwa bazy oraz uzytkownik.';
        } elseif ($dbPort < 1 || $dbPort > 65535) {
            $errors[] = 'Podaj poprawny numer portu bazy danych MySQL/MariaDB.';
        } elseif (!preg_match('/^[A-Za-z0-9_]{0,20}$/', $values['db_prefix'])) {
            $errors[] = 'Prefiks tabel MySQL/MariaDB moze zawierac maksymalnie 20 znakow (litery, cyfry i _).';
        } elseif ($hasPdoMysql) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $values['db_host'],
                    $dbPort,
                    $values['db_name']
                );
                $testPdo = new PDO($dsn, $values['db_user'], $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ]);
                $testPdo->query('SELECT 1');
            } catch (Throwable $e) {
                $errors[] = 'Nie udalo sie polaczyc z baza MySQL/MariaDB: ' . $e->getMessage();
            }
        }
    }

    if (!preg_match('/^[A-Za-z0-9_.-]{2,60}$/', $values['admin_user'])) {
        $errors[] = 'Login administratora powinien miec 2-60 znakow (litery, cyfry, ., _ lub -).';
    }

    if (filter_var($values['admin_email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Podaj poprawny adres e-mail administratora.';
    }

    if (strlen($adminPass) < 8) {
        $errors[] = 'Haslo administratora musi miec co najmniej 8 znakow.';
    }

    if ($values['create_client_user'] === '1') {
        if (!preg_match('/^[A-Za-z0-9_.-]{2,60}$/', $values['client_user'])) {
            $errors[] = 'Login konta testowego klienta powinien miec 2-60 znakow.';
        }
        if (filter_var($values['client_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Podaj poprawny adres e-mail konta klienta.';
        }
        if (strlen($clientPass) < 8) {
            $errors[] = 'Haslo konta klienta musi miec co najmniej 8 znakow.';
        }
        if ($values['client_user'] === $values['admin_user']) {
            $errors[] = 'Login konta klienta musi roznic sie od loginu administratora.';
        }
    }

    if ($values['github_repo'] !== '' && !preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $values['github_repo'])) {
        $errors[] = 'Repozytorium GitHub musi miec format wlasciciel/nazwa (np. firma/strona-www).';
    }

    // Obsluga uploadu logo (SVG / PNG / WebP)
    $logoFileName = '';
    if ($errors === [] && isset($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadError = (int) $_FILES['logo']['error'];
        if ($uploadError !== UPLOAD_ERR_OK) {
            $errors[] = 'Blad podczas przesylania pliku logo (kod ' . $uploadError . ').';
        } else {
            $tmpPath = (string) $_FILES['logo']['tmp_name'];
            $origName = (string) $_FILES['logo']['name'];
            $size = (int) $_FILES['logo']['size'];

            if ($size > 2 * 1024 * 1024) {
                $errors[] = 'Plik logo nie moze przekraczac 2 MB.';
            } else {
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($tmpPath);

                $allowed = [
                    'png' => ['image/png'],
                    'webp' => ['image/webp'],
                    'svg' => ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'],
                ];

                if (!isset($allowed[$ext]) || !in_array($mime, $allowed[$ext], true)) {
                    $errors[] = 'Logo musi byc w formacie SVG, PNG lub WebP.';
                } else {
                    $uploadsDir = __DIR__ . '/storage/uploads';
                    $targetName = 'logo.' . $ext;
                    $targetPath = $uploadsDir . '/' . $targetName;

                    if ($ext === 'svg') {
                        $rawSvg = (string) file_get_contents($tmpPath);
                        if (stripos($rawSvg, '<svg') === false) {
                            $errors[] = 'Przeslany plik SVG jest nieprawidlowy.';
                        } elseif (file_put_contents($targetPath, sanitizeSvg($rawSvg)) === false) {
                            $errors[] = 'Nie udalo sie zapisac pliku logo SVG.';
                        } else {
                            $logoFileName = $targetName;
                        }
                    } elseif (!move_uploaded_file($tmpPath, $targetPath)) {
                        $errors[] = 'Nie udalo sie zapisac pliku logo.';
                    } else {
                        $logoFileName = $targetName;
                    }
                }
            }
        }
    }

    if ($errors === []) {
        $configDir = __DIR__ . '/config';
        $generatedApiKey = bin2hex(random_bytes(32));
        $secKey = bin2hex(random_bytes(32));

        $configData = [
            'app.name' => $values['company_name'] . ' CMS',
            'sec-key' => $secKey,
            'site_url' => $values['domain'],
            'i18n' => 'pl',
            'bowtie' => [
                'api_key' => $generatedApiKey,
                'db_type' => $values['db_type'],
                'github_repo' => $values['github_repo'],
                'github_pat' => $githubPat,
                'site_meta' => [
                    'company_name' => $values['company_name'],
                    'domain' => $values['domain'],
                    'logo' => $logoFileName,
                    'primary_color' => strtoupper($values['primary_color']),
                    'contact_email' => $values['contact_email'],
                    'contact_phone' => $values['contact_phone'],
                    'contact_address' => $values['contact_address'],
                ],
            ],
        ];

        if ($values['db_type'] === 'mysql') {
            $dbPort = (int) $values['db_port'];
            $configData['database'] = [
                'server' => sprintf('mysql://%s:%d/%s', $values['db_host'], $dbPort, $values['db_name']),
                'options' => [
                    'db' => $values['db_name'],
                    'dbname' => $values['db_name'],
                    'host' => $values['db_host'],
                    'port' => $dbPort,
                    'username' => $values['db_user'],
                    'password' => $dbPass,
                    'prefix' => $values['db_prefix'],
                    'charset' => 'utf8mb4',
                ],
                'driverOptions' => [],
            ];
            $configData['bowtie']['mariadb'] = [
                'host' => $values['db_host'],
                'port' => $dbPort,
                'dbname' => $values['db_name'],
                'user' => $values['db_user'],
                'prefix' => $values['db_prefix'],
            ];
        }

        $configPhp = "<?php\nreturn " . var_export($configData, true) . ";\n";
        if (file_put_contents($configDir . '/config.php', $configPhp, LOCK_EX) === false) {
            $errors[] = 'Nie udalo sie zapisac pliku cms/config/config.php. Sprawdz uprawnienia zapisu.';
        } else {
            try {
                if (!class_exists('Cockpit')) {
                    require __DIR__ . '/bootstrap.php';
                }
                $app = Cockpit::instance(__DIR__);
                $now = time();

                // 1. Konto administratora Cockpit CMS
                if ($app->dataStorage->getCollection('system/users')->count() === 0) {
                    $adminAccount = [
                        'active' => true,
                        'user' => $values['admin_user'],
                        'name' => $values['admin_user'],
                        'email' => $values['admin_email'],
                        'password' => $app->hash($adminPass),
                        'i18n' => 'pl',
                        'role' => 'admin',
                        'theme' => 'auto',
                        '_created' => $now,
                        '_modified' => $now,
                    ];
                    $app->dataStorage->save('system/users', $adminAccount);
                }

                // 2. Rola "klient" z cms/storage/system/roles.php
                $rolesFile = __DIR__ . '/storage/system/roles.php';
                $rolesDef = is_file($rolesFile) ? require $rolesFile : [];
                if (is_array($rolesDef) && isset($rolesDef['klient'])) {
                    $klientDef = $rolesDef['klient'];
                    $klientPerms = array_filter(
                        is_array($klientDef['permissions'] ?? null) ? $klientDef['permissions'] : [],
                        static fn($val) => (bool) $val
                    );

                    if (!$app->dataStorage->findOne('system/roles', ['appid' => 'klient'])) {
                        $klientRole = [
                            'appid' => 'klient',
                            'name' => (string) ($klientDef['name'] ?? 'Klient'),
                            'info' => (string) ($klientDef['info'] ?? ''),
                            'permissions' => $klientPerms,
                            'expressions' => [],
                            '_created' => $now,
                            '_modified' => $now,
                        ];
                        $app->dataStorage->save('system/roles', $klientRole);
                    }
                }

                // 3. Rola read-only dla Astro build API oraz klucz API
                if (!$app->dataStorage->findOne('system/roles', ['appid' => 'bowtie_api'])) {
                    $apiRole = [
                        'appid' => 'bowtie_api',
                        'name' => 'bowtieCMS API (Read-only)',
                        'info' => 'Tylko odczyt opublikowanych podstron i wpisow dla builda Astro SSG',
                        'permissions' => [
                            'content/pages/read' => true,
                            'content/posts/read' => true,
                        ],
                        'expressions' => [],
                        '_created' => $now,
                        '_modified' => $now,
                    ];
                    $app->dataStorage->save('system/roles', $apiRole);
                }

                $apiKeyDoc = [
                    'key' => $generatedApiKey,
                    'name' => 'bowtieCMS Astro Build',
                    'role' => 'bowtie_api',
                    'meta' => [],
                    '_created' => $now,
                    '_modified' => $now,
                ];
                $app->dataStorage->save('system/api_keys', $apiKeyDoc);

                // 4. Opcjonalne konto testowe z rola "klient"
                if ($values['create_client_user'] === '1' && !$app->dataStorage->findOne('system/users', ['user' => $values['client_user']])) {
                    $clientAccount = [
                        'active' => true,
                        'user' => $values['client_user'],
                        'name' => 'Klient',
                        'email' => $values['client_email'],
                        'password' => $app->hash($clientPass),
                        'i18n' => 'pl',
                        'role' => 'klient',
                        'theme' => 'auto',
                        '_created' => $now,
                        '_modified' => $now,
                    ];
                    $app->dataStorage->save('system/users', $clientAccount);
                }

                // 5. Startowa strona "home", aby API i Astro od razu zwracaly tresc
                if ($app->dataStorage->getCollection('content/collections/pages')->count() === 0) {
                    $starterHome = [
                        'title' => 'Strona główna',
                        'slug' => 'home',
                        'seoDescription' => 'Oficjalna strona internetowa ' . $values['company_name'],
                        'sections' => [
                            [
                                'component' => 'hero',
                                'settings' => [
                                    'heading' => 'Witamy w ' . $values['company_name'],
                                    'subheading' => 'To jest startowa sekcja Hero wygenerowana przez kreator bowtieCMS Kickstart. Mozesz ja dowolnie edytowac w panelu CMS.',
                                    'ctaText' => 'Skontaktuj się',
                                    'ctaLink' => $values['contact_email'] !== '' ? 'mailto:' . $values['contact_email'] : '#main-content',
                                ],
                            ],
                            [
                                'component' => 'text',
                                'settings' => [
                                    'content' => '<h2>Pierwsze kroki</h2><p>Zaloguj sie do panelu <strong>/cms</strong>, edytuj kolekcje <em>Podstrony</em> i dodaj wlasne sekcje lub podstrony.</p>',
                                ],
                            ],
                        ],
                        '_state' => 1,
                        '_created' => $now,
                        '_modified' => $now,
                    ];
                    $app->dataStorage->save('content/collections/pages', $starterHome);
                }

                $app->helper('acl')->cache();
                $app->helper('api')->cache();
                $app->trigger('app.system.install');

                if (file_put_contents($installedMarker, gmdate('c') . "\n", LOCK_EX) === false) {
                    $errors[] = 'Nie udalo sie utworzyc pliku znacznika cms/.installed.';
                } else {
                    $completed = true;
                    @unlink(__FILE__);
                }
            } catch (Throwable $e) {
                @unlink($configDir . '/config.php');
                $errors[] = 'Blad podczas inicjalizacji Cockpit CMS: ' . $e->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>bowtieCMS — Kreator startowy Kickstart</title>
  <style>
    :root { --primary: #467099; --bg: #f8fafc; --card: #ffffff; --text: #0f172a; --muted: #475569; --border: #cbd5e1; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; }
    .wrap { max-width: 780px; margin: 2.5rem auto; padding: 0 1rem; }
    .card { background: var(--card); border: 1px solid #e2e8f0; border-radius: 14px; padding: 2rem; box-shadow: 0 4px 20px rgba(15, 23, 42, .05); }
    h1 { margin: 0 0 .5rem; font-size: 1.65rem; }
    h2 { margin: 1.75rem 0 .75rem; font-size: 1.05rem; border-bottom: 1px solid #e2e8f0; padding-bottom: .35rem; color: var(--primary); }
    p.lead { margin: 0 0 1.25rem; color: var(--muted); }
    .hint { font-size: .82rem; color: var(--muted); margin: .25rem 0 .75rem; }
    .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
    .full { grid-column: 1 / -1; }
    label { display: block; font-size: .875rem; font-weight: 600; margin-bottom: .3rem; }
    label.inline { display: flex; align-items: center; gap: .5rem; font-weight: 600; cursor: pointer; }
    input[type="text"], input[type="email"], input[type="password"], input[type="url"], input[type="number"], input[type="file"] {
      width: 100%; padding: .6rem .75rem; border: 1px solid var(--border); border-radius: 8px; font-size: .95rem; background: #fff;
    }
    input[type="color"] { width: 64px; height: 40px; padding: 2px; border: 1px solid var(--border); border-radius: 8px; cursor: pointer; }
    .color-row { display: flex; gap: .6rem; align-items: center; }
    .alert { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 1rem; border-radius: 8px; margin-bottom: 1.25rem; }
    .alert ul { margin: 0; padding-left: 1.25rem; }
    .success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 1.25rem; border-radius: 10px; }
    .code { display: block; margin: .75rem 0; padding: .85rem; background: #0f172a; color: #f8fafc; border-radius: 8px; font-family: monospace; white-space: pre-wrap; word-break: break-all; font-size: .84rem; }
    .btn { display: inline-block; margin-top: 1rem; padding: .7rem 1.2rem; border-radius: 8px; background: var(--primary); color: #fff; text-decoration: none; font-weight: 600; }
    .db-choices { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .85rem; margin-bottom: .75rem; }
    .db-choice { position: relative; display: block; border: 2px solid #e2e8f0; border-radius: 10px; padding: .9rem 1rem; cursor: pointer; background: #fff; transition: border-color .15s, background .15s; }
    .db-choice:has(input:checked) { border-color: var(--primary); background: #f0f6fb; }
    .db-choice input[type="radio"] { margin-right: .45rem; accent-color: var(--primary); }
    .db-choice strong { display: inline; font-size: .95rem; }
    .db-choice p { margin: .35rem 0 0; font-size: .8rem; color: var(--muted); font-weight: 400; }
    button { margin-top: 1.75rem; width: 100%; padding: .85rem 1.25rem; border: 0; border-radius: 10px; background: var(--primary); color: #fff; font-size: 1rem; font-weight: 600; cursor: pointer; }
    button:hover { filter: brightness(0.95); }
    @media (max-width: 640px) { .grid, .db-choices { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>bowtieCMS Kickstart</h1>
      <p class="lead">Kreator startowy dla Cockpit CMS v2.14.1 oraz frontendu Astro SSG.</p>

      <?php if ($failedChecks !== []): ?>
        <div class="alert">
          <strong>Hosting nie spelnia wymagan srodowiskowych:</strong>
          <ul>
            <?php foreach ($failedChecks as $checkError): ?>
              <li><?= h($checkError) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php elseif ($completed): ?>
        <div class="success">
          <h2>Instalacja zakonczona pomyslnie</h2>
          <p>Utworzono <code>cms/config/config.php</code>, konto administratora, role <code>klient</code>, klucz API oraz startowa podstrone <code>home</code>. Plik <code>install.php</code> zostal automatycznie usuniety.</p>
          <p><strong>Gotowa konfiguracja <code>.env</code> do lokalnych testow Astro (lub sekretow GitHub Actions):</strong></p>
          <pre class="code">COCKPIT_API_URL=<?= h($values['domain']) ?><?= h(rtrim($cmsBasePath, '/')) ?>/api
COCKPIT_API_KEY=<?= h($generatedApiKey) ?>
COCKPIT_ASSET_URL=<?= h($values['domain']) ?><?= h(rtrim($cmsBasePath, '/')) ?>/storage/uploads
BOWTIE_META_URL=<?= h($values['domain']) ?><?= h(rtrim($cmsBasePath, '/')) ?>/site-meta.php</pre>
          <a class="btn" href="<?= h($cmsBasePath) ?>">Otworz panel Cockpit CMS</a>
        </div>
      <?php else: ?>
        <?php if ($errors !== []): ?>
          <div class="alert">
            <ul>
              <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= h((string) $_SESSION['kickstart_csrf']) ?>">

          <h2>1. Dane firmy i identyfikacja</h2>
          <div class="grid">
            <div>
              <label for="company_name">Nazwa firmy *</label>
              <input id="company_name" name="company_name" type="text" required value="<?= h($values['company_name']) ?>">
            </div>
            <div>
              <label for="domain">Domena / URL hostingu *</label>
              <input id="domain" name="domain" type="url" required value="<?= h($values['domain']) ?>">
            </div>
            <div>
              <label for="logo">Logo witryny (SVG, PNG lub WebP, max 2 MB)</label>
              <input id="logo" name="logo" type="file" accept=".svg,.png,.webp,image/svg+xml,image/png,image/webp">
            </div>
            <div>
              <label for="primary_color_picker">Kolor przewodni HEX *</label>
              <div class="color-row">
                <input id="primary_color_picker" type="color" value="<?= h($values['primary_color']) ?>" oninput="document.getElementById('primary_color').value=this.value">
                <input id="primary_color" name="primary_color" type="text" required pattern="^#[0-9A-Fa-f]{6}$" value="<?= h($values['primary_color']) ?>" oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value))document.getElementById('primary_color_picker').value=this.value">
              </div>
            </div>
          </div>

          <h2>2. Dane kontaktowe do stopki</h2>
          <div class="grid">
            <div>
              <label for="contact_email">E-mail kontaktowy</label>
              <input id="contact_email" name="contact_email" type="email" value="<?= h($values['contact_email']) ?>" placeholder="kontakt@domena.pl">
            </div>
            <div>
              <label for="contact_phone">Telefon</label>
              <input id="contact_phone" name="contact_phone" type="text" value="<?= h($values['contact_phone']) ?>" placeholder="+48 600 000 000">
            </div>
            <div class="full">
              <label for="contact_address">Adres siedziby</label>
              <input id="contact_address" name="contact_address" type="text" value="<?= h($values['contact_address']) ?>" placeholder="ul. Przykladowa 10, 00-001 Warszawa">
            </div>
          </div>

          <h2>3. Konto administratora CMS</h2>
          <div class="grid">
            <div>
              <label for="admin_user">Login administratora *</label>
              <input id="admin_user" name="admin_user" type="text" required value="<?= h($values['admin_user']) ?>">
            </div>
            <div>
              <label for="admin_email">E-mail administratora *</label>
              <input id="admin_email" name="admin_email" type="email" required value="<?= h($values['admin_email']) ?>" placeholder="admin@domena.pl">
            </div>
            <div class="full">
              <label for="admin_password">Haslo administratora (min. 8 znakow) *</label>
              <input id="admin_password" name="admin_password" type="password" required minlength="8" autocomplete="new-password">
            </div>
          </div>

          <h2>4. Konto testowe klienta (rola ograniczona)</h2>
          <p class="hint">Ulatwia natychmiastowe przetestowanie widoku klienta (tylko Podstrony i Zasoby).</p>
          <div class="grid">
            <div class="full">
              <label class="inline">
                <input type="checkbox" name="create_client_user" value="1" <?= $values['create_client_user'] === '1' ? 'checked' : '' ?> onchange="document.getElementById('client-fields').style.display=this.checked?'grid':'none'">
                Utworz konto testowe z rola "klient"
              </label>
            </div>
          </div>
          <div id="client-fields" class="grid" style="margin-top:.75rem;<?= $values['create_client_user'] === '1' ? '' : 'display:none;' ?>">
            <div>
              <label for="client_user">Login klienta</label>
              <input id="client_user" name="client_user" type="text" value="<?= h($values['client_user']) ?>">
            </div>
            <div>
              <label for="client_email">E-mail klienta</label>
              <input id="client_email" name="client_email" type="email" value="<?= h($values['client_email']) ?>" placeholder="klient@domena.pl">
            </div>
            <div class="full">
              <label for="client_password">Haslo klienta (min. 8 znakow)</label>
              <input id="client_password" name="client_password" type="password" minlength="8" autocomplete="new-password">
            </div>
          </div>

          <h2>5. Wybor bazy danych CMS</h2>
          <p class="hint">Wybierz, gdzie maja byc przechowywane wszystkie tresci, uzytkownicy, role i konfiguracja panelu.</p>
          <div class="db-choices">
            <label class="db-choice">
              <input type="radio" name="db_type" value="sqlite" <?= $values['db_type'] === 'sqlite' ? 'checked' : '' ?> onchange="toggleDbType(this.value)">
              <strong>Baza w plikach projektu (SQLite)</strong>
              <p>Pliki <code>cms/storage/data/*.sqlite</code> w katalogu projektu — dziala od razu bez konfiguracji zewnetrznego serwera.</p>
            </label>
            <label class="db-choice">
              <input type="radio" name="db_type" value="mysql" <?= $values['db_type'] === 'mysql' ? 'checked' : '' ?> <?= $hasPdoMysql ? '' : 'disabled' ?> onchange="toggleDbType(this.value)">
              <strong>Baza MySQL / MariaDB na hostingu</strong>
              <p>
                <?= $hasPdoMysql
                  ? 'Zapisuje kolekcje, uzytkownikow i zasoby bezposrednio w bazie MySQL/MariaDB na Twoim hostingu.'
                  : 'Niedostepne: brak rozszerzenia PHP pdo_mysql na tym serwerze.' ?>
              </p>
            </label>
          </div>
          <div id="mysql-fields" class="grid" style="margin-top:.75rem;<?= $values['db_type'] === 'mysql' ? '' : 'display:none;' ?>">
            <div>
              <label for="db_host">Host MySQL / MariaDB *</label>
              <input id="db_host" name="db_host" type="text" data-mysql-req="1" <?= $values['db_type'] === 'mysql' ? 'required' : '' ?> value="<?= h($values['db_host']) ?>">
            </div>
            <div>
              <label for="db_port">Port *</label>
              <input id="db_port" name="db_port" type="number" data-mysql-req="1" <?= $values['db_type'] === 'mysql' ? 'required' : '' ?> value="<?= h($values['db_port']) ?>">
            </div>
            <div>
              <label for="db_name">Nazwa bazy danych *</label>
              <input id="db_name" name="db_name" type="text" data-mysql-req="1" <?= $values['db_type'] === 'mysql' ? 'required' : '' ?> value="<?= h($values['db_name']) ?>" placeholder="np. nazwa_bazy">
            </div>
            <div>
              <label for="db_user">Uzytkownik bazy *</label>
              <input id="db_user" name="db_user" type="text" data-mysql-req="1" <?= $values['db_type'] === 'mysql' ? 'required' : '' ?> value="<?= h($values['db_user']) ?>" placeholder="np. user_bazy">
            </div>
            <div>
              <label for="db_pass">Haslo bazy</label>
              <input id="db_pass" name="db_pass" type="password" autocomplete="new-password">
            </div>
            <div>
              <label for="db_prefix">Prefiks tabel (opcjonalnie)</label>
              <input id="db_prefix" name="db_prefix" type="text" pattern="^[A-Za-z0-9_]{0,20}$" value="<?= h($values['db_prefix']) ?>" placeholder="bowtie_">
            </div>
          </div>
          <script>
            function toggleDbType(val) {
              var box = document.getElementById('mysql-fields');
              var isMysql = val === 'mysql';
              if (box) box.style.display = isMysql ? 'grid' : 'none';
              document.querySelectorAll('[data-mysql-req]').forEach(function (el) {
                el.required = isMysql;
              });
            }
          </script>

          <h2>6. Integracja GitHub Actions (opcjonalnie w trybie testowym)</h2>
          <p class="hint">Mozesz zostawic puste na czas testow CMS i uzupelnic pozniej w <code>cms/config/config.php</code>.</p>
          <div class="grid">
            <div>
              <label for="github_repo">Repozytorium GitHub (owner/repo)</label>
              <input id="github_repo" name="github_repo" type="text" value="<?= h($values['github_repo']) ?>" placeholder="agencja/klient-www">
            </div>
            <div>
              <label for="github_pat">GitHub PAT</label>
              <input id="github_pat" name="github_pat" type="password" autocomplete="off" placeholder="ghp_... lub github_pat_...">
            </div>
          </div>

          <button type="submit">Zainstaluj Cockpit CMS i zapisz konfiguracje</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>

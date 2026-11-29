<?php
/**
 * bowtieCMS — Kreator startowy Kickstart (samousuwajacy sie po instalacji).
 */

declare(strict_types=1);

session_start();

$installedMarker = __DIR__ . '/.installed';
if (is_file($installedMarker)) {
    http_response_code(403);
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><title>bowtieCMS</title></head><body><h1>Instalacja zostala juz zakonczona.</h1><p><a href="/cms">Przejdz do panelu CMS</a></p></body></html>';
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

$errors = [];
$completed = false;
$generatedApiKey = '';

$values = [
    'company_name' => '',
    'domain' => '',
    'primary_color' => '#467099',
    'contact_email' => '',
    'contact_phone' => '',
    'contact_address' => '',
    'db_host' => 'localhost',
    'db_port' => '3306',
    'db_name' => '',
    'db_user' => '',
    'admin_user' => 'admin',
    'admin_email' => '',
    'github_repo' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['kickstart_csrf'], $csrf)) {
        $errors[] = 'Nieprawidlowy token bezpieczenstwa (CSRF). Odswiez strone i sprobuj ponownie.';
    }

    foreach ($values as $key => $default) {
        $values[$key] = trim((string) ($_POST[$key] ?? $default));
    }

    $dbPass = (string) ($_POST['db_pass'] ?? '');
    $adminPass = (string) ($_POST['admin_password'] ?? '');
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

    if ($values['db_host'] === '' || $values['db_name'] === '' || $values['db_user'] === '') {
        $errors[] = 'Dane dostepowe do bazy MariaDB (host, nazwa bazy, uzytkownik) sa wymagane.';
    }

    $dbPort = (int) $values['db_port'];
    if ($dbPort < 1 || $dbPort > 65535) {
        $errors[] = 'Podaj poprawny numer portu bazy danych.';
    }

    if (!preg_match('/^[A-Za-z0-9_-]{3,40}$/', $values['admin_user'])) {
        $errors[] = 'Login administratora powinien miec 3-40 znakow (litery, cyfry, _ lub -).';
    }

    if (filter_var($values['admin_email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Podaj poprawny adres e-mail administratora.';
    }

    if (strlen($adminPass) < 8) {
        $errors[] = 'Haslo administratora musi miec co najmniej 8 znakow.';
    }

    if (!preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $values['github_repo'])) {
        $errors[] = 'Repozytorium GitHub musi miec format wlasciciel/nazwa (np. firma/strona-www).';
    }

    if ($githubPat === '') {
        $errors[] = 'Token GitHub PAT jest wymagany do automatycznej publikacji.';
    }

    // Weryfikacja polaczenia PDO z MariaDB
    if ($errors === []) {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $values['db_host'],
                $dbPort,
                $values['db_name']
            );
            new PDO($dsn, $values['db_user'], $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);
        } catch (Throwable $e) {
            $errors[] = 'Nie udalo sie polaczyc z baza MariaDB: ' . $e->getMessage();
        }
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
                    if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) {
                        $errors[] = 'Nie mozna utworzyc katalogu cms/storage/uploads.';
                    } else {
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
    }

    // Zapis config.php, utworzenie znacznika .installed i samousuniecie instalatora
    if ($errors === []) {
        $configDir = __DIR__ . '/config';
        if (!is_dir($configDir) && !mkdir($configDir, 0755, true) && !is_dir($configDir)) {
            $errors[] = 'Nie mozna utworzyc katalogu cms/config.';
        } else {
            $generatedApiKey = bin2hex(random_bytes(32));
            $secKey = bin2hex(random_bytes(32));
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $values['db_host'],
                $dbPort,
                $values['db_name']
            );

            $configData = [
                'app.name' => $values['company_name'] . ' CMS',
                'sec-key' => $secKey,
                'i18n' => 'pl',
                'database' => [
                    'server' => $dsn,
                    'options' => [
                        'user' => $values['db_user'],
                        'password' => $dbPass,
                    ],
                ],
                'bowtie' => [
                    'api_key' => $generatedApiKey,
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
                    'admin' => [
                        'user' => $values['admin_user'],
                        'email' => $values['admin_email'],
                        'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT),
                    ],
                ],
            ];

            $configPhp = "<?php\nreturn " . var_export($configData, true) . ";\n";
            if (file_put_contents($configDir . '/config.php', $configPhp, LOCK_EX) === false) {
                $errors[] = 'Nie udalo sie zapisac pliku cms/config/config.php. Sprawdz uprawnienia zapisu.';
            } elseif (file_put_contents($installedMarker, gmdate('c') . "\n", LOCK_EX) === false) {
                $errors[] = 'Nie udalo sie utworzyc pliku znacznika cms/.installed.';
            } else {
                $completed = true;
                @unlink(__FILE__);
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
    .wrap { max-width: 760px; margin: 2.5rem auto; padding: 0 1rem; }
    .card { background: var(--card); border: 1px solid #e2e8f0; border-radius: 14px; padding: 2rem; box-shadow: 0 4px 20px rgba(15, 23, 42, .05); }
    h1 { margin: 0 0 .5rem; font-size: 1.65rem; }
    h2 { margin: 1.75rem 0 .75rem; font-size: 1.1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: .35rem; color: var(--primary); }
    p.lead { margin: 0 0 1.5rem; color: var(--muted); }
    .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
    .full { grid-column: 1 / -1; }
    label { display: block; font-size: .875rem; font-weight: 600; margin-bottom: .3rem; }
    input[type="text"], input[type="email"], input[type="password"], input[type="url"], input[type="number"], input[type="file"] {
      width: 100%; padding: .6rem .75rem; border: 1px solid var(--border); border-radius: 8px; font-size: .95rem; background: #fff;
    }
    input[type="color"] { width: 64px; height: 40px; padding: 2px; border: 1px solid var(--border); border-radius: 8px; cursor: pointer; }
    .color-row { display: flex; gap: .6rem; align-items: center; }
    .alert { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 1rem; border-radius: 8px; margin-bottom: 1.25rem; }
    .alert ul { margin: 0; padding-left: 1.25rem; }
    .success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 1.25rem; border-radius: 10px; }
    .code { display: block; margin: .75rem 0; padding: .75rem; background: #0f172a; color: #f8fafc; border-radius: 8px; font-family: monospace; word-break: break-all; font-size: .875rem; }
    button { margin-top: 1.75rem; width: 100%; padding: .85rem 1.25rem; border: 0; border-radius: 10px; background: var(--primary); color: #fff; font-size: 1rem; font-weight: 600; cursor: pointer; }
    button:hover { filter: brightness(0.95); }
    @media (max-width: 640px) { .grid { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>bowtieCMS Kickstart</h1>
      <p class="lead">Jednorazowa konfiguracja witryny klienta, polaczenia MariaDB oraz automatyzacji publikacji GitHub Actions.</p>

      <?php if ($completed): ?>
        <div class="success">
          <h2>Instalacja zakonczona pomyslnie</h2>
          <p>Plik <code>cms/config/config.php</code> oraz znacznik <code>cms/.installed</code> zostaly utworzone, a instalator <code>install.php</code> zostal usuniety z serwera.</p>
          <p><strong>Skopiuj ponizszy klucz do sekretow GitHub Actions (<code>COCKPIT_API_KEY</code>):</strong></p>
          <code class="code"><?= h($generatedApiKey) ?></code>
          <p>Pozostale wymagane sekrety repozytorium: <code>COCKPIT_API_URL</code>, <code>COCKPIT_ASSET_URL</code>, <code>BOWTIE_META_URL</code>, <code>FTP_SERVER</code>, <code>FTP_USERNAME</code>, <code>FTP_PASSWORD</code>, <code>FTP_SERVER_DIR</code>.</p>
          <p><a href="/cms">Przejdz do panelu Cockpit CMS</a></p>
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
              <input id="company_name" name="company_name" type="text" required value="<?= h($values['company_name']) ?>" placeholder="np. Studio Przyklad Sp. z o.o.">
            </div>
            <div>
              <label for="domain">Domena docelowa *</label>
              <input id="domain" name="domain" type="url" required value="<?= h($values['domain']) ?>" placeholder="https://domena-klienta.pl">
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
              <input id="contact_email" name="contact_email" type="email" value="<?= h($values['contact_email']) ?>" placeholder="kontakt@domena-klienta.pl">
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

          <h2>3. Baza danych MariaDB</h2>
          <div class="grid">
            <div>
              <label for="db_host">Host *</label>
              <input id="db_host" name="db_host" type="text" required value="<?= h($values['db_host']) ?>">
            </div>
            <div>
              <label for="db_port">Port *</label>
              <input id="db_port" name="db_port" type="number" required value="<?= h($values['db_port']) ?>">
            </div>
            <div>
              <label for="db_name">Nazwa bazy *</label>
              <input id="db_name" name="db_name" type="text" required value="<?= h($values['db_name']) ?>">
            </div>
            <div>
              <label for="db_user">Uzytkownik bazy *</label>
              <input id="db_user" name="db_user" type="text" required value="<?= h($values['db_user']) ?>">
            </div>
            <div class="full">
              <label for="db_pass">Haslo bazy</label>
              <input id="db_pass" name="db_pass" type="password" autocomplete="new-password">
            </div>
          </div>

          <h2>4. Konto administratora CMS</h2>
          <div class="grid">
            <div>
              <label for="admin_user">Login administratora *</label>
              <input id="admin_user" name="admin_user" type="text" required value="<?= h($values['admin_user']) ?>">
            </div>
            <div>
              <label for="admin_email">E-mail administratora *</label>
              <input id="admin_email" name="admin_email" type="email" required value="<?= h($values['admin_email']) ?>">
            </div>
            <div class="full">
              <label for="admin_password">Haslo administratora (min. 8 znakow) *</label>
              <input id="admin_password" name="admin_password" type="password" required minlength="8" autocomplete="new-password">
            </div>
          </div>

          <h2>5. Integracja CI/CD (GitHub Actions)</h2>
          <div class="grid">
            <div>
              <label for="github_repo">Repozytorium GitHub (owner/repo) *</label>
              <input id="github_repo" name="github_repo" type="text" required value="<?= h($values['github_repo']) ?>" placeholder="agencja/klient-www">
            </div>
            <div>
              <label for="github_pat">GitHub PAT *</label>
              <input id="github_pat" name="github_pat" type="password" required autocomplete="off" placeholder="ghp_... lub github_pat_...">
            </div>
          </div>

          <button type="submit">Zapisz konfiguracje i zakoncz instalacje</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>

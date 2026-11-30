<?php
/**
 * bowtieCMS — Endpoint JSON wystawiajacy metadane witryny z Kickstartu dla Astro.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$configPath = __DIR__ . '/config/config.php';
if (!is_file($configPath)) {
    http_response_code(503);
    echo json_encode(['error' => 'CMS is not configured yet'], JSON_UNESCAPED_UNICODE);
    exit;
}

$config = require $configPath;
$bowtie = is_array($config) ? ($config['bowtie'] ?? null) : null;

if (!is_array($bowtie) || empty($bowtie['api_key'])) {
    http_response_code(503);
    echo json_encode(['error' => 'bowtieCMS metadata is unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}

$providedKey = '';
if (!empty($_SERVER['HTTP_API_KEY'])) {
    $providedKey = trim((string) $_SERVER['HTTP_API_KEY']);
} elseif (!empty($_SERVER['HTTP_X_BOWTIE_KEY'])) {
    $providedKey = trim((string) $_SERVER['HTTP_X_BOWTIE_KEY']);
} elseif (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
    $auth = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
    if (stripos($auth, 'Bearer ') === 0) {
        $providedKey = trim(substr($auth, 7));
    }
}

if ($providedKey === '' || !hash_equals((string) $bowtie['api_key'], $providedKey)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$meta = is_array($bowtie['site_meta'] ?? null) ? $bowtie['site_meta'] : [];

$blogAddonDir = __DIR__ . '/addons/Blog';
$blogSettingsFile = __DIR__ . '/storage/data/blog.settings.php';
$blogSaved = is_file($blogSettingsFile) ? @include($blogSettingsFile) : [];
if (!is_array($blogSaved)) {
    $blogSaved = [];
}
$blogSlug = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim((string) ($blogSaved['slug'] ?? 'blog'))));
$blogSlug = trim((string) $blogSlug, '-') ?: 'blog';

$themeLayoutFile = __DIR__ . '/storage/data/theme.layout.php';
$themeLayout = is_file($themeLayoutFile) ? @include($themeLayoutFile) : null;
$themeDesign = (is_array($themeLayout) && is_array($themeLayout['design'] ?? null)) ? $themeLayout['design'] : [];

$translationsSettingsFile = __DIR__ . '/storage/data/translations.settings.php';
$translationsSaved = is_file($translationsSettingsFile) ? @include($translationsSettingsFile) : [];
if (!is_array($translationsSaved)) {
    $translationsSaved = [];
}
$trDefaultLocale = strtolower(preg_replace('/[^a-z0-9-]/i', '', (string) ($translationsSaved['default_locale'] ?? 'pl'))) ?: 'pl';
$trDefaultName = trim(strip_tags((string) ($translationsSaved['default_name'] ?? 'Polski'))) ?: strtoupper($trDefaultLocale);
$trLanguages = [];
$trRawLangs = is_array($translationsSaved['languages'] ?? null)
    ? $translationsSaved['languages']
    : [['code' => 'en', 'name' => 'English', 'enabled' => true]];
foreach ($trRawLangs as $entry) {
    if (!is_array($entry) || (isset($entry['enabled']) && !$entry['enabled'])) {
        continue;
    }
    $code = strtolower(preg_replace('/[^a-z0-9-]/i', '', (string) ($entry['code'] ?? '')));
    if ($code === '' || $code === $trDefaultLocale || $code === 'default') {
        continue;
    }
    $name = trim(strip_tags((string) ($entry['name'] ?? ''))) ?: strtoupper($code);
    $trLanguages[] = ['code' => $code, 'name' => $name];
}

$effectivePrimary = (string) ($themeDesign['colors']['light']['primary'] ?? $meta['primary_color'] ?? '#467099');
if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $effectivePrimary)) {
    $effectivePrimary = '#467099';
}

$effectiveLogo = (string) ($meta['logo'] ?? '');
if (!empty($themeDesign['identity']['logo']['path'])) {
    $effectiveLogo = (string) $themeDesign['identity']['logo']['path'];
} elseif (!empty($themeDesign['identity']['logo']) && is_string($themeDesign['identity']['logo'])) {
    $effectiveLogo = (string) $themeDesign['identity']['logo'];
} elseif (!empty($themeDesign['identity']['logoUrl'])) {
    $effectiveLogo = (string) $themeDesign['identity']['logoUrl'];
}

$response = [
    'company_name' => (string) ($meta['company_name'] ?? 'bowtieCMS'),
    'domain' => (string) ($meta['domain'] ?? ''),
    'logo' => $effectiveLogo,
    'primary_color' => $effectivePrimary,
    'contact' => [
        'email' => (string) ($meta['contact_email'] ?? ''),
        'phone' => (string) ($meta['contact_phone'] ?? ''),
        'address' => (string) ($meta['contact_address'] ?? ''),
    ],
    'blog' => [
        'enabled' => is_dir($blogAddonDir),
        'type_name' => trim((string) ($blogSaved['type_name'] ?? '')) ?: 'Wpisy blogowe',
        'singular_name' => trim((string) ($blogSaved['singular_name'] ?? '')) ?: 'Wpis',
        'slug' => $blogSlug,
        'show_in_nav' => (bool) ($blogSaved['show_in_nav'] ?? true),
        'words_per_minute' => max(100, min(400, (int) ($blogSaved['words_per_minute'] ?? 200))),
    ],
    'theme_layout' => is_array($themeLayout) ? $themeLayout : null,
    'translations' => [
        'default_locale' => $trDefaultLocale,
        'default_name' => $trDefaultName,
        'languages' => $trLanguages,
    ],
];

if ($method === 'HEAD') {
    exit;
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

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

$response = [
    'company_name' => (string) ($meta['company_name'] ?? 'bowtieCMS'),
    'domain' => (string) ($meta['domain'] ?? ''),
    'logo' => (string) ($meta['logo'] ?? ''),
    'primary_color' => (string) ($meta['primary_color'] ?? '#467099'),
    'contact' => [
        'email' => (string) ($meta['contact_email'] ?? ''),
        'phone' => (string) ($meta['contact_phone'] ?? ''),
        'address' => (string) ($meta['contact_address'] ?? ''),
    ],
];

if ($method === 'HEAD') {
    exit;
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

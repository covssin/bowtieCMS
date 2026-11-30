<?php
// Lokalny router dla wbudowanego serwera PHP (php -S 127.0.0.1:8080 -t cms router.php)
$cmsDir = __DIR__ . '/cms';
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($uriPath === '/cms' || $uriPath === '/cms/') {
    header('Location: /', true, 302);
    exit;
}
if (str_starts_with($uriPath, '/cms/')) {
    header('Location: ' . substr($uriPath, 4), true, 302);
    exit;
}

if (
    preg_match('#^/\.(?!well-known/)#', $uriPath) ||
    preg_match('#^/(?:config|modules|addons|lib)/.*\.php$#i', $uriPath) ||
    preg_match('#^/storage/(?:data|content|system|cache|logs|tmp(?!/thumbs(?:/|$)))(?:/|$)#', $uriPath)
) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$targetFile = $cmsDir . $uriPath;

if ($uriPath === '/' && !is_file($cmsDir . '/.installed') && is_file($cmsDir . '/install.php')) {
    header('Location: /install.php', true, 302);
    exit;
}

if ($uriPath !== '/' && is_file($targetFile)) {
    return false;
}

chdir($cmsDir);
require $cmsDir . '/index.php';
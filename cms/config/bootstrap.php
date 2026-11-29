<?php
/**
 * bowtieCMS — Cockpit CMS v2 bootstrap hook:
 * 1. Webhook wyzwalajacy build GitHub Actions (bowtie-update) z 15s debounce i limitem 3s.
 * 2. Wielojęzycznosc panelu (PL / EN + kompatybilnosc z plikami .pot / .po).
 */

require_once __DIR__ . '/i18n/pot-helper.php';

if (!function_exists('bowtie_trigger_github_deploy')) {
    function bowtie_trigger_github_deploy(string $eventName = 'content.update'): void
    {
        $configFile = __DIR__ . '/config.php';
        if (!is_file($configFile)) {
            return;
        }

        $config = require $configFile;
        $bowtie = is_array($config) ? ($config['bowtie'] ?? []) : [];

        $repo = trim((string) ($bowtie['github_repo'] ?? ''));
        $pat = trim((string) ($bowtie['github_pat'] ?? ''));

        if ($repo === '' || $pat === '') {
            return;
        }

        $debounceSeconds = 15;
        $storageDir = dirname(__DIR__) . '/storage';
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0755, true);
        }

        $lockFile = $storageDir . '/.last_dispatch';
        $fp = @fopen($lockFile, 'c+');
        if ($fp !== false) {
            if (@flock($fp, LOCK_EX)) {
                $raw = stream_get_contents($fp);
                $lastDispatch = is_string($raw) ? (int) trim($raw) : 0;
                $now = time();

                if ($lastDispatch > 0 && ($now - $lastDispatch) < $debounceSeconds) {
                    @flock($fp, LOCK_UN);
                    @fclose($fp);
                    return;
                }

                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, (string) $now);
                fflush($fp);
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }

        $url = sprintf('https://api.github.com/repos/%s/dispatches', $repo);
        $payload = json_encode([
            'event_type' => 'bowtie-update',
            'client_payload' => [
                'source' => 'cockpit',
                'event' => $eventName,
                'timestamp' => gmdate('c'),
            ],
        ], JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            return;
        }

        $headers = [
            'Accept: application/vnd.github+json',
            'Authorization: Bearer ' . $pat,
            'X-GitHub-Api-Version: 2022-11-28',
            'User-Agent: bowtieCMS-webhook/1.0',
            'Content-Type: application/json',
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT => 3,
                ]);
                $response = curl_exec($ch);
                $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);

                if ($response === false || $statusCode >= 400) {
                    error_log(sprintf('[bowtieCMS] GitHub dispatch failed (HTTP %d): %s', $statusCode, $error ?: (string) $response));
                }
                return;
            }
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $payload,
                'timeout' => 3,
                'ignore_errors' => true,
            ],
        ]);
        @file_get_contents($url, false, $context);
    }
}

if (!function_exists('bowtie_render_lang_switcher')) {
    function bowtie_render_lang_switcher(Lime\App $app, string $activeLocale, array $languages, string $extraClass = ''): string
    {
        $currentRoute = (string) ($app->request->route ?? '/');
        $redirectTarget = $app->routeUrl($currentRoute);
        if (!empty($_SERVER['QUERY_STRING'])) {
            $redirectTarget .= '?' . $_SERVER['QUERY_STRING'];
        }

        $buttons = [];
        foreach ($languages as $code => $label) {
            $isActive = ($code === $activeLocale);
            $href = $app->routeUrl('/bowtie-lang/' . rawurlencode($code)) . '?redirect=' . rawurlencode($redirectTarget);
            $cls = $isActive
                ? 'kiss-button kiss-button-small kiss-button-primary'
                : 'kiss-button kiss-button-small';
            $buttons[] = sprintf(
                '<a href="%s" class="%s" title="%s" hreflang="%s">%s</a>',
                htmlspecialchars($href, ENT_QUOTES, 'UTF-8'),
                $cls,
                htmlspecialchars($label, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($code, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars(strtoupper($code), ENT_QUOTES, 'UTF-8')
            );
        }

        return sprintf(
            '<div class="kiss-button-group %s" role="group" aria-label="%s">%s</div>',
            htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($app->helper('i18n')->get('Interface language', 'Interface language'), ENT_QUOTES, 'UTF-8'),
            implode('', $buttons)
        );
    }
}

if (isset($app) && is_object($app) && method_exists($app, 'on')) {
    // 1. Webhooki publikacji tresci
    $app->on('content.item.save', function () {
        bowtie_trigger_github_deploy('content.item.save');
    });

    $app->on('content.remove.before', function () {
        bowtie_trigger_github_deploy('content.remove.before');
    });

    $app->on('content.item.remove', function () {
        bowtie_trigger_github_deploy('content.item.remove');
    });

    $app->on('content.items.remove', function () {
        bowtie_trigger_github_deploy('content.items.remove');
    });

    // 2. Wielojęzycznosc panelu i ladowanie plikow .po/.pot
    $cmsRoot = dirname(__DIR__);

    $app->on('app.admin.request', function ($request) use ($cmsRoot) {
        $languages = bowtie_discover_panel_languages($cmsRoot);
        $user = $this->helper('auth')->getUser();

        $requested = '';
        if (isset($_GET['lang']) && is_string($_GET['lang'])) {
            $requested = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['lang']);
        } elseif (isset($_COOKIE['bowtie_lang']) && is_string($_COOKIE['bowtie_lang'])) {
            $requested = preg_replace('/[^a-zA-Z0-9_-]/', '', $_COOKIE['bowtie_lang']);
        }

        if ($requested !== '' && isset($languages[$requested])) {
            $this['i18n'] = $requested;
            if (is_array($user) && ($user['i18n'] ?? '') !== $requested) {
                $user['i18n'] = $requested;
                $this->helper('auth')->setUser($user, false);
            }
        } elseif (is_array($user) && !empty($user['i18n']) && isset($languages[$user['i18n']])) {
            $this['i18n'] = $user['i18n'];
        }
    }, 2000);

    $app->on('after', function () {
        if (isset($this->request, $this->response) && $this->request->route === '/app.i18n.data.js') {
            $this->response->headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0';
        }
    });

    $app->on('app.admin.i18n.load', function ($locale, $i18n) use ($cmsRoot) {
        if (!is_string($locale) || $locale === '') {
            return;
        }

        $poCandidates = [
            "{$cmsRoot}/config/i18n/{$locale}/{$locale}.po",
            "{$cmsRoot}/config/i18n/{$locale}.po",
        ];

        $cacheDir = "{$cmsRoot}/storage/cache";
        foreach ($poCandidates as $poPath) {
            if (is_file($poPath)) {
                bowtie_parse_po_file($poPath, $cacheDir);
                $cacheFile = rtrim($cacheDir, '/\\') . '/i18n.' . md5($poPath) . '.po.cache.php';
                if (is_file($cacheFile)) {
                    $i18n->load($cacheFile, $locale);
                }
                break;
            }
        }
    });

    $app->on('app.admin.init', function () use ($cmsRoot) {
        $this->bind('/bowtie-lang/:locale', function ($params) use ($cmsRoot) {
            $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($params['locale'] ?? ''));
            $languages = bowtie_discover_panel_languages($cmsRoot);

            if (!isset($languages[$locale])) {
                $locale = 'en';
            }

            setcookie('bowtie_lang', $locale, [
                'expires' => time() + 86400 * 365,
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);

            $user = $this->helper('auth')->getUser();
            if (is_array($user) && !empty($user['_id'])) {
                $user['i18n'] = $locale;
                $this->helper('session')->write($this->helper('auth')->sessionKey, $user);

                $dbUser = $this->dataStorage->findOne('system/users', ['_id' => $user['_id']]);
                if (is_array($dbUser)) {
                    $dbUser['i18n'] = $locale;
                    $dbUser['_modified'] = time();
                    $this->dataStorage->save('system/users', $dbUser);
                }
            }

            $redirect = (string) ($this->param('redirect', '') ?? '');
            if ($redirect === '' || !str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
                $redirect = $this->routeUrl('/');
            }

            $this->reroute($redirect);
        });
    });

    $app->on('app.layout.init', function () use ($cmsRoot) {
        $languages = bowtie_discover_panel_languages($cmsRoot);
        if (count($languages) < 2) {
            return;
        }
        $activeLocale = (string) $this->helper('i18n')->locale;
        $this->blocks['app.layout.header'][] = bowtie_render_lang_switcher($this, $activeLocale, $languages, 'kiss-margin-small-start');
        $this->blocks['app.layout.head'][] = '<script>document.documentElement.lang=' . json_encode($activeLocale) . ';</script>';
    });

    $app->on('app.login.dialog.footer', function () use ($cmsRoot) {
        $languages = bowtie_discover_panel_languages($cmsRoot);
        if (count($languages) < 2) {
            return;
        }
        $activeLocale = (string) $this->helper('i18n')->locale;
        echo '<div class="kiss-margin-top kiss-flex kiss-flex-center">'
            . bowtie_render_lang_switcher($this, $activeLocale, $languages)
            . '</div>';
    });
}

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

if (!function_exists('bowtie_render_theme_toggle')) {
    function bowtie_render_theme_toggle(Lime\App $app, string $extraClass = ''): string
    {
        $isPl = str_starts_with((string) $app->helper('i18n')->locale, 'pl');
        $ariaLabel = $isPl ? 'Przełącz tryb jasny / ciemny' : 'Toggle light / dark theme';
        $toDarkText = $isPl ? 'Ciemny' : 'Dark';
        $toLightText = $isPl ? 'Jasny' : 'Light';
        $toDarkTitle = $isPl ? 'Przełącz na tryb ciemny' : 'Switch to dark mode';
        $toLightTitle = $isPl ? 'Przełącz na tryb jasny' : 'Switch to light mode';

        return sprintf(
            '<button type="button" class="kiss-button kiss-button-small bowtie-theme-toggle %s" data-bowtie-theme-toggle="1" aria-label="%s" title="%s">'
            . '<span class="bowtie-theme-opt-dark" title="%s"><icon>dark_mode</icon><span>%s</span></span>'
            . '<span class="bowtie-theme-opt-light" title="%s"><icon>light_mode</icon><span>%s</span></span>'
            . '</button>',
            htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($toDarkTitle, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($toDarkText, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($toLightTitle, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($toLightText, ENT_QUOTES, 'UTF-8')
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

        if (isset($_COOKIE['bowtie_theme']) && is_string($_COOKIE['bowtie_theme'])) {
            $cookieTheme = strtolower(trim($_COOKIE['bowtie_theme']));
            if (in_array($cookieTheme, ['light', 'dark', 'auto'], true)) {
                $this['theme/default'] = $cookieTheme;
                if (is_array($user) && ($user['theme'] ?? '') !== $cookieTheme) {
                    $user['theme'] = $cookieTheme;
                    $this->helper('auth')->setUser($user, false);
                }
            }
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

    $app->on('app.filestorage.init', function (&$storages) {
        if (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST'])) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $origin = ($isHttps ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $map = [
            '#app' => '#app:',
            '#root' => '#root:',
            'root' => '#root:',
            'tmp' => '#tmp:',
            'cache' => '#cache:',
            '#uploads' => '#uploads:',
            'uploads' => '#uploads:',
        ];
        foreach ($map as $key => $pathAlias) {
            if (!isset($storages[$key])) {
                continue;
            }
            $rel = $this->pathToUrl($pathAlias, false);
            if (is_string($rel) && $rel !== '') {
                $storages[$key]['url'] = rtrim($origin, '/') . '/' . ltrim(rtrim($rel, '/'), '/');
            }
        }
    });

    $app->on('app.admin.init', function () use ($cmsRoot) {
        // Automatycznie odswiez cache modeli tresci, gdy plik *.model.php zostal zaktualizowany
        $modelsDir = $cmsRoot . '/storage/content';
        if (is_dir($modelsDir)) {
            $latestMtime = 0;
            foreach (glob($modelsDir . '/*.model.php') ?: [] as $modelFile) {
                $mt = (int) (@filemtime($modelFile) ?: 0);
                if ($mt > $latestMtime) {
                    $latestMtime = $mt;
                }
            }
            if ($latestMtime > 0) {
                $cachedMtime = (int) $this->memory->get('bowtie.models_mtime', 0);
                if ($latestMtime > $cachedMtime) {
                    if (isset($this->helpers['content.model'])) {
                        $this->helper('content.model')->cache(true);
                    }
                    $this->memory->set('bowtie.models_mtime', $latestMtime);
                }
            }
        }

        $this->bind('/bowtie-assets/bowtie-block-list.js', function () use ($cmsRoot) {
            $this->helper('session')->close();
            $this->response->mime = 'js';
            $file = $cmsRoot . '/config/assets/bowtie-block-list.js';
            return is_file($file) ? file_get_contents($file) : '';
        });

        $this->bind('/bowtie-assets/field-layout.js', function () use ($cmsRoot) {
            $this->helper('session')->close();
            $this->response->mime = 'js';
            $file = $cmsRoot . '/config/assets/field-layout.js';
            return is_file($file) ? file_get_contents($file) : '';
        });

        $this->bind('/bowtie-assets/field-textarea.js', function () use ($cmsRoot) {
            $this->helper('session')->close();
            $this->response->mime = 'js';
            $file = $cmsRoot . '/config/assets/field-textarea.js';
            return is_file($file) ? file_get_contents($file) : '';
        });

        $this->bind('/bowtie-assets/gutenberg-editor.css', function () use ($cmsRoot) {
            $this->helper('session')->close();
            $this->response->mime = 'css';
            $file = $cmsRoot . '/config/assets/gutenberg-editor.css';
            return is_file($file) ? file_get_contents($file) : '';
        });

        $this->bind('/bowtie-theme/:mode', function ($params) {
            $mode = strtolower(trim((string) ($params['mode'] ?? 'auto')));
            if (!in_array($mode, ['light', 'dark', 'auto'], true)) {
                $mode = 'auto';
            }

            if ($mode === 'auto') {
                setcookie('bowtie_theme', '', [
                    'expires' => time() - 3600,
                    'path' => '/',
                    'httponly' => false,
                    'samesite' => 'Lax',
                ]);
            } else {
                setcookie('bowtie_theme', $mode, [
                    'expires' => time() + 86400 * 365,
                    'path' => '/',
                    'httponly' => false,
                    'samesite' => 'Lax',
                ]);
            }

            $user = $this->helper('auth')->getUser();
            if (is_array($user) && !empty($user['_id'])) {
                $user['theme'] = $mode;
                $this->helper('session')->write($this->helper('auth')->sessionKey, $user);

                $dbUser = $this->dataStorage->findOne('system/users', ['_id' => $user['_id']]);
                if (is_array($dbUser)) {
                    $dbUser['theme'] = $mode;
                    $dbUser['_modified'] = time();
                    $this->dataStorage->save('system/users', $dbUser);
                }
            }

            $this->response->mime = 'json';
            return ['theme' => $mode];
        });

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
        $primaryColor = '#467099';
        $cfgFile = $cmsRoot . '/config/config.php';
        if (is_file($cfgFile)) {
            $cfg = @include $cfgFile;
            $rawColor = is_array($cfg) ? (string) ($cfg['bowtie']['site_meta']['primary_color'] ?? '') : '';
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', $rawColor)) {
                $primaryColor = $rawColor;
            }
        }

        $activeTheme = (string) ($this->helper('theme')->theme() ?? 'auto');
        $metaScheme = in_array($activeTheme, ['light', 'dark'], true) ? $activeTheme : 'light dark';

        $foucScript = <<<'HTML'
<script>
(function(){
  try {
    var meta = document.querySelector('meta[name="color-scheme"]');
    var stored = localStorage.getItem('color-scheme');
    if (stored === 'light' || stored === 'dark') {
      if (meta) meta.content = stored;
      document.documentElement.setAttribute('data-theme', stored);
    } else {
      var srv = document.documentElement.getAttribute('data-theme');
      if (srv === 'light' || srv === 'dark') {
        if (meta) meta.content = srv;
      } else {
        if (meta) meta.content = 'light dark';
        var sysDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.setAttribute('data-theme', sysDark ? 'dark' : 'light');
      }
    }
  } catch (e) {
    try {
      var fb = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', fb);
    } catch (_) {}
  }
})();
</script>
HTML;

        $themeEndpointBase = json_encode($this->routeUrl('/bowtie-theme/'), JSON_UNESCAPED_SLASHES);
        $themeRuntimeScript = <<<HTML
<script>
(function(){
  if (window.__bowtieThemeInit) return;
  window.__bowtieThemeInit = true;
  var endpointBase = {$themeEndpointBase};
  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function getSystemScheme() {
    return mq && mq.matches ? 'dark' : 'light';
  }

  function applyColorScheme(storedOrNull, fromStorage) {
    var meta = document.querySelector('meta[name="color-scheme"]');
    var resolved = (storedOrNull === 'light' || storedOrNull === 'dark') ? storedOrNull : getSystemScheme();
    if (meta) {
      meta.content = (storedOrNull === 'light' || storedOrNull === 'dark') ? storedOrNull : 'light dark';
    }
    document.documentElement.setAttribute('data-theme', resolved);
    if (!fromStorage) {
      try {
        if (storedOrNull === 'light' || storedOrNull === 'dark') {
          localStorage.setItem('color-scheme', storedOrNull);
        } else {
          localStorage.removeItem('color-scheme');
        }
      } catch (e) {}
    }
  }

  // Re-sync after app.php inline auto-theme script runs
  try {
    var initStored = localStorage.getItem('color-scheme');
    if (initStored === 'light' || initStored === 'dark') {
      applyColorScheme(initStored, true);
    }
  } catch (e) {}

  document.addEventListener('click', function (ev) {
    var btn = ev.target && ev.target.closest ? ev.target.closest('[data-bowtie-theme-toggle]') : null;
    if (!btn) return;
    var currentAttr = document.documentElement.getAttribute('data-theme');
    var current = (currentAttr === 'light' || currentAttr === 'dark') ? currentAttr : getSystemScheme();
    var target = current === 'dark' ? 'light' : 'dark';
    var sys = getSystemScheme();
    var nextStored = (target === sys) ? null : target;
    var serverMode = nextStored || 'auto';

    applyColorScheme(nextStored, false);

    try {
      fetch(endpointBase + encodeURIComponent(serverMode), {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      }).catch(function () {});
    } catch (e) {}
  });

  window.addEventListener('storage', function (ev) {
    if (ev.key === 'color-scheme') {
      applyColorScheme(ev.newValue, true);
    }
  });

  if (mq && typeof mq.addEventListener === 'function') {
    mq.addEventListener('change', function () {
      var stored = null;
      try { stored = localStorage.getItem('color-scheme'); } catch (e) {}
      if (stored !== 'light' && stored !== 'dark') {
        applyColorScheme(null, true);
      }
    });
  }

  // Sync if changed via Account settings (/system/users/user)
  if (typeof MutationObserver !== 'undefined') {
    new MutationObserver(function (mutations) {
      mutations.forEach(function (m) {
        if (m.attributeName === 'data-theme') {
          var val = document.documentElement.getAttribute('data-theme');
          var meta = document.querySelector('meta[name="color-scheme"]');
          if (!meta) return;
          if (val === 'auto') {
            meta.content = 'light dark';
            try { localStorage.removeItem('color-scheme'); } catch (e) {}
            document.documentElement.setAttribute('data-theme', getSystemScheme());
          } else if (val === 'light' || val === 'dark') {
            var expected = (val === getSystemScheme()) ? null : val;
            if (meta.content !== (expected || 'light dark') && expected) {
              meta.content = val;
            }
          }
        }
      });
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
  }
})();
</script>
HTML;

        $this->blocks['app.layout.head'][] = '<meta name="color-scheme" content="' . htmlspecialchars($metaScheme, ENT_QUOTES, 'UTF-8') . '">';
        $this->blocks['app.layout.head'][] = $foucScript;
        $this->blocks['app.layout.head'][] = '<style>:root{--bowtie-primary:' . htmlspecialchars($primaryColor, ENT_QUOTES, 'UTF-8') . ';}</style>';
        $this->blocks['app.layout.head'][] = '<link rel="stylesheet" href="' . htmlspecialchars($this->routeUrl('/bowtie-assets/gutenberg-editor.css'), ENT_QUOTES, 'UTF-8') . '">';
        $blockListJs = json_encode($this->routeUrl('/bowtie-assets/bowtie-block-list.js'), JSON_UNESCAPED_SLASHES);
        $fieldLayoutJs = json_encode($this->routeUrl('/bowtie-assets/field-layout.js'), JSON_UNESCAPED_SLASHES);
        $fieldTextareaJs = json_encode($this->routeUrl('/bowtie-assets/field-textarea.js'), JSON_UNESCAPED_SLASHES);
        $this->blocks['app.layout.head'][] = '<script type="module">if(window.VueView){VueView.component("bowtie-block-list",' . $blockListJs . ');VueView.component("field-layout",' . $fieldLayoutJs . ');VueView.component("field-textarea",' . $fieldTextareaJs . ');}</script>';

        $this->blocks['app.layout.header'][] = bowtie_render_theme_toggle($this, 'kiss-margin-small-start');
        $this->blocks['app.layout.footer'][] = $themeRuntimeScript;

        $languages = bowtie_discover_panel_languages($cmsRoot);
        if (count($languages) < 2) {
            return;
        }
        $activeLocale = (string) $this->helper('i18n')->locale;
        $this->blocks['app.layout.header'][] = bowtie_render_lang_switcher($this, $activeLocale, $languages, 'kiss-margin-small-start');
        $this->blocks['app.layout.head'][] = '<script>document.documentElement.lang=' . json_encode($activeLocale) . ';</script>';
    });

    // Panel boczny strony w stylu WordPressa (Tytul, Slug, Opis meta pod Stanem publikacji)
    $app->on('content.collection.item.aside', function ($model) {
        if (!is_array($model) || ($model['name'] ?? '') !== 'pages') {
            return;
        }
        $isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
        $tCardTitle = $isPl ? 'Ustawienia strony i SEO' : 'Page & SEO settings';
        $tTitle = $isPl ? 'Tytuł podstrony (SEO / Nagłówek)' : 'Page title (SEO / Heading)';
        $tSlug = $isPl ? 'Adres URL (slug)' : 'Permalink (slug)';
        $tSlugGen = $isPl ? 'Z tytułu' : 'From title';
        $tMeta = $isPl ? 'Opis meta (SEO Description)' : 'Meta description (SEO)';
        ?>
        <kiss-card class="kiss-margin kiss-padding bowtie-wp-page-panel" theme="contrast bordered" style="order:2;">
            <div class="kiss-text-caption kiss-size-xsmall kiss-text-bold kiss-margin-small-bottom" style="display:flex;align-items:center;gap:6px;">
                <icon style="font-size:16px;">article</icon>
                <span><?= htmlspecialchars($tCardTitle, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="kiss-margin-small">
                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                    <?= htmlspecialchars($tTitle, ENT_QUOTES, 'UTF-8') ?> <span class="kiss-color-danger">*</span>
                </label>
                <input
                    type="text"
                    class="kiss-input kiss-input-small kiss-width-1-1"
                    v-model="item.title"
                    placeholder="np. Oferta lub Strona główna"
                    required
                />
            </div>

            <div class="kiss-margin-small">
                <div class="kiss-flex kiss-flex-middle kiss-margin-xsmall-bottom">
                    <label class="kiss-size-xsmall kiss-text-bold kiss-flex-1">
                        <?= htmlspecialchars($tSlug, ENT_QUOTES, 'UTF-8') ?> <span class="kiss-color-danger">*</span>
                    </label>
                    <button
                        type="button"
                        class="kiss-button kiss-button-small"
                        style="padding:1px 6px;font-size:10px;line-height:1.4;"
                        @click="item.slug = (item.title || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ł/g, 'l').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')"
                    >
                        <?= htmlspecialchars($tSlugGen, ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
                <input
                    type="text"
                    class="kiss-input kiss-input-small kiss-width-1-1 kiss-text-monospace"
                    v-model="item.slug"
                    placeholder="np. oferta"
                    required
                />
                <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top kiss-text-truncate">
                    URL: <code style="font-size:11px;">{{ item.slug === 'home' ? '/' : '/' + (item.slug || '') }}</code>
                </div>
            </div>

            <div class="kiss-margin-xsmall">
                <label class="kiss-size-xsmall kiss-text-bold kiss-display-block kiss-margin-xsmall-bottom">
                    <?= htmlspecialchars($tMeta, ENT_QUOTES, 'UTF-8') ?>
                </label>
                <textarea
                    class="kiss-textarea kiss-input kiss-width-1-1 kiss-size-small"
                    v-model="item.seoDescription"
                    rows="3"
                    maxlength="160"
                    placeholder="Krótki opis widoczny w wynikach Google (max 160 znaków)"
                    style="min-height:74px;resize:vertical;"
                ></textarea>
                <div class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                    {{ (item.seoDescription || '').length }} / 160
                </div>
            </div>
        </kiss-card>
        <?php
    });

    $app->on('app.login.dialog.footer', function () use ($cmsRoot, $app) {
        $languages = bowtie_discover_panel_languages($cmsRoot);
        $activeLocale = (string) $this->helper('i18n')->locale;
        $langHtml = count($languages) >= 2 ? bowtie_render_lang_switcher($this, $activeLocale, $languages) : '';
        $endpointBase = json_encode($this->routeUrl('/bowtie-theme/'), JSON_UNESCAPED_SLASHES);
        $cssUrl = htmlspecialchars($this->routeUrl('/bowtie-assets/gutenberg-editor.css'), ENT_QUOTES, 'UTF-8');
        echo '<link rel="stylesheet" href="' . $cssUrl . '">'
            . '<div class="kiss-margin-top kiss-flex kiss-flex-center kiss-flex-middle" gap="small">'
            . bowtie_render_theme_toggle($this)
            . $langHtml
            . '</div>'
            . '<script>(function(){if(window.__bowtieThemeInit)return;window.__bowtieThemeInit=true;var eb=' . $endpointBase . ';var mq=window.matchMedia?window.matchMedia("(prefers-color-scheme: dark)"):null;function sys(){return mq&&mq.matches?"dark":"light";}function apply(s){var r=(s==="light"||s==="dark")?s:sys();document.documentElement.setAttribute("data-theme",r);try{if(s==="light"||s==="dark")localStorage.setItem("color-scheme",s);else localStorage.removeItem("color-scheme");}catch(e){}}try{var st=localStorage.getItem("color-scheme");if(st==="light"||st==="dark")apply(st);}catch(e){}document.addEventListener("click",function(ev){var b=ev.target&&ev.target.closest?ev.target.closest("[data-bowtie-theme-toggle]"):null;if(!b)return;var cur=document.documentElement.getAttribute("data-theme");cur=(cur==="light"||cur==="dark")?cur:sys();var tgt=cur==="dark"?"light":"dark";var nxt=(tgt===sys())?null:tgt;apply(nxt);fetch(eb+encodeURIComponent(nxt||"auto"),{credentials:"same-origin"}).catch(function(){});});})();</script>';
    });
}

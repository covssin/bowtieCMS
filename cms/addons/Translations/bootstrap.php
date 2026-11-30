<?php

$this->module('translations')->extend([

    'settingsFile' => function (): string {
        return APP_DIR . '/storage/data/translations.settings.php';
    },

    'defaults' => function (): array {
        return [
            'default_locale' => 'pl',
            'default_name' => 'Polski',
            'languages' => [
                ['code' => 'en', 'name' => 'English', 'enabled' => true],
            ],
            'provider' => 'openai', // 'openai' | 'deepl'
            'openai_api_key' => '',
            'openai_model' => 'gpt-4o-mini',
            'openai_base_url' => 'https://api.openai.com/v1',
            'deepl_api_key' => '',
            'deepl_plan' => 'auto', // 'auto' | 'free' | 'pro'
            'auto_translate_slug' => true,
        ];
    },

    'normalizeLangCode' => function (string $code): string {
        $clean = strtolower(trim($code));
        $clean = preg_replace('/[^a-z0-9-]/', '', $clean);
        return substr((string) $clean, 0, 12);
    },

    'slugify' => function (string $text): string {
        $map = [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
            'Ą' => 'a', 'Ć' => 'c', 'Ę' => 'e', 'Ł' => 'l', 'Ń' => 'n', 'Ó' => 'o', 'Ś' => 's', 'Ź' => 'z', 'Ż' => 'z',
            'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'á' => 'a',
            'ñ' => 'n', 'ç' => 'c', 'č' => 'c', 'š' => 's', 'ž' => 'z', 'ř' => 'r', 'ě' => 'e', 'ů' => 'u', 'ý' => 'y',
        ];
        $str = strtr(trim($text), $map);
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
            if (is_string($conv) && $conv !== '') {
                $str = $conv;
            }
        }
        $str = strtolower($str);
        $str = preg_replace('/[^a-z0-9]+/', '-', $str);
        return trim((string) $str, '-');
    },

    'settings' => function (): array {
        $defaults = $this->defaults();
        $file = $this->settingsFile();
        $saved = is_file($file) ? @include($file) : [];
        if (!is_array($saved)) {
            $saved = [];
        }

        $merged = array_merge($defaults, $saved);

        $defaultLocale = $this->normalizeLangCode((string) ($merged['default_locale'] ?? 'pl'));
        if ($defaultLocale === '' || $defaultLocale === 'default') {
            $defaultLocale = 'pl';
        }
        $merged['default_locale'] = $defaultLocale;
        $merged['default_name'] = trim(strip_tags((string) ($merged['default_name'] ?? 'Polski'))) ?: strtoupper($defaultLocale);

        $rawLangs = is_array($merged['languages'] ?? null) ? $merged['languages'] : [];
        $langs = [];
        $seen = [$defaultLocale => true, 'default' => true];
        foreach ($rawLangs as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $code = $this->normalizeLangCode((string) ($entry['code'] ?? ''));
            if ($code === '' || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $name = trim(strip_tags((string) ($entry['name'] ?? '')));
            $langs[] = [
                'code' => $code,
                'name' => $name !== '' ? $name : strtoupper($code),
                'enabled' => !isset($entry['enabled']) || (bool) $entry['enabled'],
            ];
        }
        $merged['languages'] = $langs;

        $provider = strtolower(trim((string) ($merged['provider'] ?? 'openai')));
        $merged['provider'] = in_array($provider, ['openai', 'deepl'], true) ? $provider : 'openai';
        $merged['openai_api_key'] = trim((string) ($merged['openai_api_key'] ?? ''));
        $merged['openai_model'] = trim((string) ($merged['openai_model'] ?? '')) ?: 'gpt-4o-mini';
        $baseUrl = rtrim(trim((string) ($merged['openai_base_url'] ?? '')), '/');
        $merged['openai_base_url'] = $baseUrl !== '' ? $baseUrl : 'https://api.openai.com/v1';
        $merged['deepl_api_key'] = trim((string) ($merged['deepl_api_key'] ?? ''));
        $plan = strtolower(trim((string) ($merged['deepl_plan'] ?? 'auto')));
        $merged['deepl_plan'] = in_array($plan, ['auto', 'free', 'pro'], true) ? $plan : 'auto';
        $merged['auto_translate_slug'] = !isset($merged['auto_translate_slug']) || (bool) $merged['auto_translate_slug'];

        return $merged;
    },

    'maskKey' => function (string $key): string {
        $len = strlen($key);
        if ($len === 0) {
            return '';
        }
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($key, 0, 5) . '...' . substr($key, -4);
    },

    'publicSettings' => function (): array {
        $s = $this->settings();
        return [
            'default_locale' => $s['default_locale'],
            'default_name' => $s['default_name'],
            'languages' => $s['languages'],
            'provider' => $s['provider'],
            'has_openai_key' => $s['openai_api_key'] !== '',
            'openai_key_hint' => $this->maskKey($s['openai_api_key']),
            'openai_model' => $s['openai_model'],
            'openai_base_url' => $s['openai_base_url'],
            'has_deepl_key' => $s['deepl_api_key'] !== '',
            'deepl_key_hint' => $this->maskKey($s['deepl_api_key']),
            'deepl_plan' => $s['deepl_plan'],
            'auto_translate_slug' => $s['auto_translate_slug'],
            'is_configured' => ($s['provider'] === 'deepl' ? $s['deepl_api_key'] !== '' : $s['openai_api_key'] !== ''),
        ];
    },

    'enabledLanguages' => function (): array {
        $s = $this->settings();
        $out = [];
        foreach ($s['languages'] as $lang) {
            if (!empty($lang['enabled'])) {
                $out[] = [
                    'code' => $lang['code'],
                    'name' => $lang['name'],
                ];
            }
        }
        return $out;
    },

    'saveSettings' => function (array $input): array {
        $current = $this->settings();

        $defaultLocale = $this->normalizeLangCode((string) ($input['default_locale'] ?? $current['default_locale']));
        if ($defaultLocale === '' || $defaultLocale === 'default') {
            $defaultLocale = 'pl';
        }
        $defaultName = trim(strip_tags((string) ($input['default_name'] ?? $current['default_name'])));
        if ($defaultName === '') {
            $defaultName = strtoupper($defaultLocale);
        }

        $langs = [];
        $seen = [$defaultLocale => true, 'default' => true];
        $rawLangs = isset($input['languages']) && is_array($input['languages']) ? $input['languages'] : $current['languages'];
        foreach ($rawLangs as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $code = $this->normalizeLangCode((string) ($entry['code'] ?? ''));
            if ($code === '' || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $name = trim(strip_tags((string) ($entry['name'] ?? '')));
            $langs[] = [
                'code' => $code,
                'name' => $name !== '' ? $name : strtoupper($code),
                'enabled' => !isset($entry['enabled']) || (bool) $entry['enabled'],
            ];
        }

        $provider = strtolower(trim((string) ($input['provider'] ?? $current['provider'])));
        if (!in_array($provider, ['openai', 'deepl'], true)) {
            $provider = 'openai';
        }

        $openaiKey = $current['openai_api_key'];
        if (!empty($input['clear_openai_key'])) {
            $openaiKey = '';
        } elseif (isset($input['openai_api_key']) && is_string($input['openai_api_key']) && trim($input['openai_api_key']) !== '') {
            $openaiKey = trim($input['openai_api_key']);
        }

        $deeplKey = $current['deepl_api_key'];
        if (!empty($input['clear_deepl_key'])) {
            $deeplKey = '';
        } elseif (isset($input['deepl_api_key']) && is_string($input['deepl_api_key']) && trim($input['deepl_api_key']) !== '') {
            $deeplKey = trim($input['deepl_api_key']);
        }

        $openaiModel = trim(strip_tags((string) ($input['openai_model'] ?? $current['openai_model']))) ?: 'gpt-4o-mini';
        $openaiBaseUrl = rtrim(trim((string) ($input['openai_base_url'] ?? $current['openai_base_url'])), '/');
        if ($openaiBaseUrl === '' || !preg_match('#^https?://#i', $openaiBaseUrl)) {
            $openaiBaseUrl = 'https://api.openai.com/v1';
        }

        $deeplPlan = strtolower(trim((string) ($input['deepl_plan'] ?? $current['deepl_plan'])));
        if (!in_array($deeplPlan, ['auto', 'free', 'pro'], true)) {
            $deeplPlan = 'auto';
        }

        $next = [
            'default_locale' => $defaultLocale,
            'default_name' => $defaultName,
            'languages' => $langs,
            'provider' => $provider,
            'openai_api_key' => $openaiKey,
            'openai_model' => $openaiModel,
            'openai_base_url' => $openaiBaseUrl,
            'deepl_api_key' => $deeplKey,
            'deepl_plan' => $deeplPlan,
            'auto_translate_slug' => isset($input['auto_translate_slug']) ? (bool) $input['auto_translate_slug'] : true,
        ];

        $file = $this->settingsFile();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $export = var_export($next, true);
        file_put_contents($file, "<?php\nreturn {$export};\n", LOCK_EX);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }

        if (function_exists('bowtie_trigger_github_deploy')) {
            bowtie_trigger_github_deploy('translations.settings.update');
        }

        return $this->publicSettings();
    },

    'httpRequest' => function (string $url, array $headers, string $body, int $timeout = 45): array {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('PHP cURL extension is required for translation API calls.');
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Could not initialize cURL.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => $timeout,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new \RuntimeException('Network/cURL error: ' . ($curlErr ?: 'request failed'));
        }

        $decoded = json_decode((string) $raw, true);
        return [
            'status' => $status,
            'raw' => (string) $raw,
            'json' => is_array($decoded) ? $decoded : null,
        ];
    },

    'translateWithDeepL' => function (array $texts, string $sourceLang, string $targetLang, array $settings): array {
        $apiKey = trim((string) ($settings['deepl_api_key'] ?? ''));
        if ($apiKey === '') {
            throw new \RuntimeException('Brak klucza API DeepL. Skonfiguruj go w module Tłumaczenia.');
        }

        $plan = (string) ($settings['deepl_plan'] ?? 'auto');
        $useFree = $plan === 'free' || ($plan === 'auto' && str_ends_with($apiKey, ':fx'));
        $endpoint = $useFree ? 'https://api-free.deepl.com/v2/translate' : 'https://api.deepl.com/v2/translate';

        $mapTarget = static function (string $code): string {
            $c = strtoupper(trim($code));
            if ($c === 'EN') return 'EN-US';
            if ($c === 'PT') return 'PT-PT';
            return $c;
        };

        $mapSource = static function (string $code): string {
            $parts = explode('-', strtoupper(trim($code)));
            return $parts[0] ?: 'PL';
        };

        $results = $texts;
        $chunks = array_chunk($texts, 40, true);

        foreach ($chunks as $chunk) {
            $payload = [
                'text' => array_values($chunk),
                'target_lang' => $mapTarget($targetLang),
                'source_lang' => $mapSource($sourceLang),
                'tag_handling' => 'html',
            ];

            $res = $this->httpRequest(
                $endpoint,
                [
                    'Authorization: DeepL-Auth-Key ' . $apiKey,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );

            if ($res['status'] >= 400 || !is_array($res['json']) || !isset($res['json']['translations'])) {
                $msg = (string) ($res['json']['message'] ?? $res['raw'] ?? 'Unknown DeepL API error');
                throw new \RuntimeException('DeepL API error (HTTP ' . $res['status'] . '): ' . $msg);
            }

            $keys = array_keys($chunk);
            foreach ($res['json']['translations'] as $i => $item) {
                if (isset($keys[$i]) && is_array($item) && isset($item['text'])) {
                    $results[$keys[$i]] = (string) $item['text'];
                }
            }
        }

        return $results;
    },

    'translateWithOpenAI' => function (array $texts, string $sourceLang, string $targetLang, array $settings): array {
        $apiKey = trim((string) ($settings['openai_api_key'] ?? ''));
        if ($apiKey === '') {
            throw new \RuntimeException('Brak klucza API OpenAI. Skonfiguruj go w module Tłumaczenia.');
        }

        $model = trim((string) ($settings['openai_model'] ?? 'gpt-4o-mini')) ?: 'gpt-4o-mini';
        $baseUrl = rtrim((string) ($settings['openai_base_url'] ?? 'https://api.openai.com/v1'), '/');
        $endpoint = $baseUrl . '/chat/completions';

        $targetLabel = $targetLang;
        foreach ($settings['languages'] ?? [] as $lang) {
            if (($lang['code'] ?? '') === $targetLang && !empty($lang['name'])) {
                $targetLabel = $lang['name'] . ' (' . $targetLang . ')';
                break;
            }
        }

        $results = $texts;
        $chunks = array_chunk($texts, 25, true);

        foreach ($chunks as $chunk) {
            $numbered = [];
            $origKeys = [];
            $idx = 0;
            foreach ($chunk as $origKey => $val) {
                $strKey = 'k' . $idx;
                $numbered[$strKey] = (string) $val;
                $origKeys[$strKey] = $origKey;
                $idx++;
            }

            $systemPrompt = implode("\n", [
                'You are a professional website and blog content translator.',
                "Translate every string value in the provided JSON object from language '{$sourceLang}' into target language '{$targetLabel}'.",
                'Rules:',
                '- Return ONLY a valid JSON object with the exact same keys (k0, k1, ...).',
                '- Preserve all HTML tags, attributes, links, and placeholders ({year}, {company}, etc.) intact.',
                '- Maintain natural editorial tone suitable for web headlines, SEO meta descriptions, UI buttons, and articles.',
                '- Do not add explanations, notes, or markdown wrappers.',
            ]);

            $bodyPayload = [
                'model' => $model,
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => (string) json_encode($numbered, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
                ],
            ];

            $res = $this->httpRequest(
                $endpoint,
                [
                    'Authorization: Bearer ' . $apiKey,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                (string) json_encode($bodyPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                60
            );

            if ($res['status'] >= 400 || !is_array($res['json'])) {
                $errMsg = (string) ($res['json']['error']['message'] ?? $res['raw'] ?? 'Unknown OpenAI API error');
                throw new \RuntimeException('OpenAI API error (HTTP ' . $res['status'] . '): ' . $errMsg);
            }

            $content = (string) ($res['json']['choices'][0]['message']['content'] ?? '');
            $parsed = json_decode($content, true);
            if (!is_array($parsed)) {
                throw new \RuntimeException('OpenAI returned non-JSON translation payload.');
            }

            foreach ($origKeys as $strKey => $origKey) {
                if (isset($parsed[$strKey]) && is_string($parsed[$strKey])) {
                    $results[$origKey] = $parsed[$strKey];
                }
            }
        }

        return $results;
    },

    'translateStrings' => function (array $texts, string $sourceLang, string $targetLang, ?array $overrideSettings = null): array {
        if (!count($texts)) {
            return [];
        }

        $settings = $overrideSettings ?? $this->settings();
        $provider = (string) ($settings['provider'] ?? 'openai');

        if ($provider === 'deepl') {
            return $this->translateWithDeepL($texts, $sourceLang, $targetLang, $settings);
        }

        return $this->translateWithOpenAI($texts, $sourceLang, $targetLang, $settings);
    },

    'shouldTranslateString' => function (string $key, string $value): bool {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return false;
        }

        $skipKeys = [
            'bgVariant', 'bgColor', 'textColor', 'bgOverlayColor', 'overlayColor', 'overlayOpacity',
            'bgOverlayOpacity', 'align', 'padding', 'width', 'imagePosition', 'ctaLink', 'buttonLink',
            'linkUrl', 'url', 'href', 'slug', 'path', 'mime', '_id', '_uid', 'id', 'component',
            'layoutMode', 'gap', 'radius', 'columnsCount', 'minHeight', 'verticalAlign',
            'email', 'phone', 'popular', 'highlighted', 'featured', 'bordered', 'icon', 'avatar',
            'bgImageUrl', 'imageUrl', 'badge',
        ];
        if (in_array($key, $skipKeys, true)) {
            return false;
        }

        if (preg_match('/^#[0-9a-f]{3,8}$/i', $trimmed)) {
            return false;
        }
        if (preg_match('/^[\d\s.,+\-%\/:;()]+$/', $trimmed)) {
            return false;
        }
        if (preg_match('/^(https?:\/\/|\/storage\/|\/uploads\/|mailto:|tel:)/i', $trimmed)) {
            return false;
        }
        if (filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return true;
    },

    'collectBlockStrings' => function (array $sections): array {
        $bucket = [];
        $walk = function (&$node, string $keyHint = '') use (&$walk, &$bucket): void {
            if (!is_array($node)) {
                return;
            }
            foreach ($node as $k => &$v) {
                $propName = is_string($k) ? $k : $keyHint;
                if (is_string($v)) {
                    if ($this->shouldTranslateString($propName, $v)) {
                        $idx = count($bucket);
                        $bucket[$idx] = $v;
                        $v = '__BOWTIE_TR_' . $idx . '__';
                    }
                } elseif (is_array($v)) {
                    $walk($v, $propName);
                }
            }
        };

        $cloned = json_decode((string) json_encode($sections, JSON_UNESCAPED_UNICODE), true);
        if (!is_array($cloned)) {
            $cloned = [];
        }
        $walk($cloned, '');

        return [
            'template' => $cloned,
            'strings' => $bucket,
        ];
    },

    'applyTranslatedBlockStrings' => function ($template, array $translated) {
        $apply = function (&$node) use (&$apply, $translated): void {
            if (!is_array($node)) {
                return;
            }
            foreach ($node as &$v) {
                if (is_string($v) && preg_match('/^__BOWTIE_TR_(\d+)__$/', $v, $m)) {
                    $idx = (int) $m[1];
                    $v = isset($translated[$idx]) ? (string) $translated[$idx] : '';
                } elseif (is_array($v)) {
                    $apply($v);
                }
            }
        };
        $apply($template);
        return $template;
    },

    'translateContentItem' => function (array $item, string $modelName, string $targetLang): array {
        $settings = $this->settings();
        $sourceLang = (string) ($settings['default_locale'] ?? 'pl');
        $targetCode = $this->normalizeLangCode($targetLang);

        if ($targetCode === '' || $targetCode === 'default' || $targetCode === $sourceLang) {
            throw new \InvalidArgumentException('Nieprawidłowy język docelowy: ' . $targetLang);
        }

        $queue = [];
        $metaIndices = [];

        foreach (['title', 'seoDescription'] as $field) {
            $val = trim((string) ($item[$field] ?? ''));
            if ($val !== '') {
                $idx = count($queue);
                $queue[$idx] = $val;
                $metaIndices[$field] = $idx;
            }
        }

        if ($modelName === 'posts') {
            $rt = trim((string) ($item['readingTime'] ?? ''));
            if ($rt !== '' && !ctype_digit($rt)) {
                $idx = count($queue);
                $queue[$idx] = $rt;
                $metaIndices['readingTime'] = $idx;
            }
        }

        $sections = isset($item['sections']) && is_array($item['sections']) ? $item['sections'] : [];
        $collected = $this->collectBlockStrings($sections);
        $sectionOffset = count($queue);
        foreach ($collected['strings'] as $sIdx => $text) {
            $queue[$sectionOffset + $sIdx] = $text;
        }

        if (!count($queue)) {
            return [
                'locale' => $targetCode,
                'title' => (string) ($item['title'] ?? ''),
                'slug' => (string) ($item['slug'] ?? ''),
                'seoDescription' => '',
                'readingTime' => (string) ($item['readingTime'] ?? ''),
                'sections' => $sections,
                'translatedCount' => 0,
            ];
        }

        $translated = $this->translateStrings($queue, $sourceLang, $targetCode, $settings);

        $outTitle = isset($metaIndices['title']) ? (string) ($translated[$metaIndices['title']] ?? $item['title']) : (string) ($item['title'] ?? '');
        $outSeo = isset($metaIndices['seoDescription']) ? (string) ($translated[$metaIndices['seoDescription']] ?? '') : '';
        $outReadingTime = isset($metaIndices['readingTime'])
            ? (string) ($translated[$metaIndices['readingTime']] ?? '')
            : (string) ($item['readingTime'] ?? '');

        $sectionTranslated = [];
        foreach ($collected['strings'] as $sIdx => $orig) {
            $sectionTranslated[$sIdx] = (string) ($translated[$sectionOffset + $sIdx] ?? $orig);
        }
        $outSections = $this->applyTranslatedBlockStrings($collected['template'], $sectionTranslated);

        $origSlug = trim((string) ($item['slug'] ?? ''));
        $existingTargetSlug = trim((string) ($item['slug_' . $targetCode] ?? ''));
        if ($origSlug === 'home') {
            $outSlug = 'home';
        } elseif ($existingTargetSlug !== '') {
            $outSlug = $existingTargetSlug;
        } elseif (!empty($settings['auto_translate_slug']) && $outTitle !== '') {
            $outSlug = $this->slugify($outTitle) ?: $origSlug;
        } else {
            $outSlug = $origSlug;
        }

        return [
            'locale' => $targetCode,
            'title' => $outTitle,
            'slug' => $outSlug,
            'seoDescription' => $outSeo,
            'readingTime' => $outReadingTime,
            'sections' => $outSections,
            'translatedCount' => count($queue),
        ];
    },

    'syncRolesPermissions' => function (): void {
        if ($this->app->memory->get('bowtie.translations_acl_v1')) {
            return;
        }
        $klientRole = $this->app->dataStorage->findOne('system/roles', ['appid' => 'klient']);
        if (is_array($klientRole) && empty($klientRole['permissions']['translations/manage'])) {
            $klientRole['permissions']['translations/manage'] = true;
            $klientRole['_modified'] = time();
            $this->app->dataStorage->save('system/roles', $klientRole);
            $this->app->memory->del('app.roles.permissions');
            if (isset($this->app->helpers['acl'])) {
                $this->app->helper('acl')->cache();
            }
        }
        $this->app->memory->set('bowtie.translations_acl_v1', true);
    },

]);

$this->on('app.admin.init', function () {
    include __DIR__ . '/admin.php';
});

$this->on('bootstrap', function () {
    $this->module('translations')->syncRolesPermissions();
});

<?php
/**
 * bowtieCMS — Narzedzia obslugi tlumaczen Gettext (.pot / .po) dla Cockpit CMS v2.
 * Dziala w czystym PHP bez wymogu rozszerzenia systemowego ext-gettext.
 */

if (!function_exists('bowtie_po_unescape')) {
    function bowtie_po_unescape(string $str): string
    {
        $out = '';
        $len = strlen($str);
        for ($i = 0; $i < $len; $i++) {
            $ch = $str[$i];
            if ($ch === '\\' && $i + 1 < $len) {
                $next = $str[$i + 1];
                $i++;
                switch ($next) {
                    case 'n':  $out .= "\n"; break;
                    case 'r':  $out .= "\r"; break;
                    case 't':  $out .= "\t"; break;
                    case '"':  $out .= '"'; break;
                    case '\\': $out .= '\\'; break;
                    default:   $out .= '\\' . $next; break;
                }
            } else {
                $out .= $ch;
            }
        }
        return $out;
    }
}

if (!function_exists('bowtie_po_escape')) {
    function bowtie_po_escape(string $str): string
    {
        return str_replace(
            ['\\', '"', "\r", "\n", "\t"],
            ['\\\\', '\\"', '\\r', '\\n', '\\t'],
            $str
        );
    }
}

if (!function_exists('bowtie_parse_po_file')) {
    /**
     * Parsuje plik .po / .pot do tablicy tlumaczen kompatybilnej z Cockpit i18n.
     *
     * @return array<string, mixed>
     */
    function bowtie_parse_po_file(string $poPath, ?string $cacheDir = null): array
    {
        if (!is_file($poPath)) {
            return [];
        }

        $mtime = (int) (@filemtime($poPath) ?: 0);
        $cacheFile = null;

        if ($cacheDir !== null && is_dir($cacheDir)) {
            $cacheFile = rtrim($cacheDir, '/\\') . '/i18n.' . md5($poPath) . '.po.cache.php';
            if (is_file($cacheFile) && (int) (@filemtime($cacheFile) ?: 0) >= $mtime) {
                $cached = @include $cacheFile;
                if (is_array($cached)) {
                    return $cached;
                }
            }
        }

        $lines = @file($poPath, FILE_IGNORE_NEW_LINES);
        if (!is_array($lines)) {
            return [];
        }

        $entries = [];
        $currentMsgId = null;
        $currentMsgStr = null;
        $state = null;

        $commitEntry = static function () use (&$entries, &$currentMsgId, &$currentMsgStr): void {
            if ($currentMsgId === null) {
                return;
            }
            if ($currentMsgId === '') {
                // Naglowek PO — wyciagnij nazwe jezyka jesli podana
                if ($currentMsgStr !== null && preg_match('/^X-Language-Name:\s*(.+)$/mi', $currentMsgStr, $m)) {
                    $entries['@meta'] = [
                        'language' => trim($m[1]),
                    ];
                }
            } elseif ($currentMsgStr !== null && $currentMsgStr !== '') {
                $entries[$currentMsgId] = $currentMsgStr;
            }
            $currentMsgId = null;
            $currentMsgStr = null;
        };

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);

            if ($line === '' || str_starts_with($line, '#')) {
                if ($line === '') {
                    $commitEntry();
                    $state = null;
                }
                continue;
            }

            if (preg_match('/^msgid\s+"(.*)"$/', $line, $m)) {
                $commitEntry();
                $currentMsgId = bowtie_po_unescape($m[1]);
                $currentMsgStr = '';
                $state = 'msgid';
                continue;
            }

            if (preg_match('/^msgstr(?:\[0\])?\s+"(.*)"$/', $line, $m)) {
                $currentMsgStr = bowtie_po_unescape($m[1]);
                $state = 'msgstr';
                continue;
            }

            if (preg_match('/^"(.*)"$/', $line, $m)) {
                $fragment = bowtie_po_unescape($m[1]);
                if ($state === 'msgid' && $currentMsgId !== null) {
                    $currentMsgId .= $fragment;
                } elseif ($state === 'msgstr' && $currentMsgStr !== null) {
                    $currentMsgStr .= $fragment;
                }
            }
        }

        $commitEntry();

        if ($cacheFile !== null && $entries !== []) {
            $export = "<?php\nreturn " . var_export($entries, true) . ";\n";
            @file_put_contents($cacheFile, $export, LOCK_EX);
        }

        return $entries;
    }
}

if (!function_exists('bowtie_extract_pot_strings')) {
    /**
     * Skanuje moduly Cockpit CMS oraz konfiguracje bowtieCMS w poszukiwaniu fraz UI.
     *
     * @return array<string, list<string>>
     */
    function bowtie_extract_pot_strings(string $cmsDir): array
    {
        $cmsDir = rtrim(str_replace('\\', '/', $cmsDir), '/');
        $scanDirs = [
            $cmsDir . '/modules',
            $cmsDir . '/addons',
            $cmsDir . '/config/bootstrap.php',
        ];

        $strings = [];
        $patterns = [
            '/(?:{{\s*_?t|<\?=\s*_?t|(?:^|[^a-zA-Z0-9_$])_?t|App\.i18n\.get|App\.ui\.notify|\$t)\(\s*\'((?:[^\'\\\\]|\\\\.)*?)\'\s*(?:,|\))/',
            '/(?:{{\s*_?t|<\?=\s*_?t|(?:^|[^a-zA-Z0-9_$])_?t|App\.i18n\.get|App\.ui\.notify|\$t)\(\s*"((?:[^"\\\\]|\\\\.)*?)"\s*(?:,|\))/',
        ];

        $scanFile = static function (string $filePath) use ($cmsDir, $patterns, &$strings): void {
            $content = @file_get_contents($filePath);
            if ($content === false) {
                return;
            }
            $rel = ltrim(str_replace($cmsDir, '', str_replace('\\', '/', $filePath)), '/');
            foreach ($patterns as $pattern) {
                if (preg_match_all($pattern, $content, $matches)) {
                    foreach ($matches[1] as $raw) {
                        $str = stripcslashes($raw);
                        if ($str === '' || str_starts_with($str, '$')) {
                            continue;
                        }
                        if (preg_match('/^[a-z0-9_.\-\/]+$/i', $str) && strlen($str) <= 2) {
                            continue;
                        }
                        if (!isset($strings[$str])) {
                            $strings[$str] = [];
                        }
                        if (count($strings[$str]) < 3 && !in_array($rel, $strings[$str], true)) {
                            $strings[$str][] = $rel;
                        }
                    }
                }
            }
        };

        foreach ($scanDirs as $target) {
            if (is_file($target)) {
                $scanFile($target);
                continue;
            }
            if (!is_dir($target)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target));
            foreach ($it as $file) {
                if (!$file->isFile() || !in_array($file->getExtension(), ['php', 'js'], true)) {
                    continue;
                }
                $path = str_replace('\\', '/', $file->getPathname());
                if (str_contains($path, '/vendor/') || str_contains($path, '/node_modules/') || str_contains($path, '/assets/vendor/')) {
                    continue;
                }
                $scanFile($file->getRealPath());
            }
        }

        // Dodatkowe etykiety menu z modulow i bowtieCMS
        foreach (['Assets', 'Content', 'Finder', 'API & Security', 'Updater', 'Language', 'Interface language'] as $extra) {
            if (!isset($strings[$extra])) {
                $strings[$extra] = ['config/bootstrap.php'];
            }
        }

        ksort($strings, SORT_NATURAL | SORT_FLAG_CASE);
        return $strings;
    }
}

if (!function_exists('bowtie_generate_pot')) {
    function bowtie_generate_pot(string $cmsDir, string $outPath): int
    {
        $strings = bowtie_extract_pot_strings($cmsDir);
        $date = gmdate('Y-m-d H:i+0000');

        $out = [];
        $out[] = '# bowtieCMS Panel Translation Template (GNU Gettext .pot)';
        $out[] = '# Copyright (C) ' . gmdate('Y') . ' bowtieCMS';
        $out[] = 'msgid ""';
        $out[] = 'msgstr ""';
        $out[] = '"Project-Id-Version: bowtieCMS 1.0\\n"';
        $out[] = '"POT-Creation-Date: ' . $date . '\\n"';
        $out[] = '"PO-Revision-Date: YEAR-MO-DA HO:MI+ZONE\\n"';
        $out[] = '"MIME-Version: 1.0\\n"';
        $out[] = '"Content-Type: text/plain; charset=UTF-8\\n"';
        $out[] = '"Content-Transfer-Encoding: 8bit\\n"';
        $out[] = '';

        foreach ($strings as $msgid => $refs) {
            foreach ($refs as $ref) {
                $out[] = '#: ' . $ref;
            }
            $out[] = 'msgid "' . bowtie_po_escape($msgid) . '"';
            $out[] = 'msgstr ""';
            $out[] = '';
        }

        $dir = dirname($outPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents($outPath, implode("\n", $out), LOCK_EX);
        return count($strings);
    }
}

if (!function_exists('bowtie_compile_po_to_php')) {
    function bowtie_compile_po_to_php(string $poPath, string $phpOutPath, string $languageName = ''): int
    {
        $data = bowtie_parse_po_file($poPath);
        if ($languageName !== '') {
            $data['@meta'] = ['language' => $languageName];
        } elseif (!isset($data['@meta'])) {
            $locale = basename(dirname($phpOutPath));
            $data['@meta'] = ['language' => strtoupper($locale)];
        }

        $dir = dirname($phpOutPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $content = "<?php\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($phpOutPath, $content, LOCK_EX);
        return max(0, count($data) - 1);
    }
}

if (!function_exists('bowtie_discover_panel_languages')) {
    /**
     * Zwraca liste dostepnych jezykow panelu na podstawie config/i18n/* (App.php lub *.po).
     *
     * @return array<string, string> mapa [kod => etykieta]
     */
    function bowtie_discover_panel_languages(string $cmsDir): array
    {
        $languages = [
            'en' => 'English',
        ];

        $i18nDir = rtrim($cmsDir, '/\\') . '/config/i18n';
        if (!is_dir($i18nDir)) {
            return $languages;
        }

        foreach (scandir($i18nDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $i18nDir . '/' . $entry;
            if (!is_dir($full)) {
                continue;
            }

            $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', $entry);
            if ($locale === '' || $locale === 'en') {
                continue;
            }

            $label = strtoupper($locale);
            $appPhp = $full . '/App.php';
            $poFile = $full . '/' . $locale . '.po';

            if (is_file($appPhp)) {
                $meta = @include $appPhp;
                if (is_array($meta) && !empty($meta['@meta']['language'])) {
                    $label = (string) $meta['@meta']['language'];
                }
            } elseif (is_file($poFile)) {
                $parsed = bowtie_parse_po_file($poFile, rtrim($cmsDir, '/\\') . '/storage/cache');
                if (!empty($parsed['@meta']['language'])) {
                    $label = (string) $parsed['@meta']['language'];
                }
            } else {
                continue;
            }

            $languages[$locale] = $label;
        }

        return $languages;
    }
}

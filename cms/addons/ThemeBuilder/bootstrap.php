<?php
/**
 * bowtieCMS — Moduł personalizacji Header & Footer (WYSIWYG Builder)
 */

$this->module('themebuilder')->extend([

    'defaultLayout' => function (): array {
        return [
            'header' => [
                'sticky' => true,
                'rows' => [
                    'top' => [
                        'enabled' => true,
                        'bg' => 'dark',
                        'bgColor' => '#0f172a',
                        'textColor' => 'auto',
                        'padding' => 'sm',
                        'width' => 'default',
                        'bordered' => false,
                        'slots' => [
                            'left' => [],
                            'center' => [],
                            'right' => [],
                        ],
                    ],
                    'main' => [
                        'enabled' => true,
                        'bg' => 'white',
                        'bgColor' => '#ffffff',
                        'textColor' => 'auto',
                        'padding' => 'md',
                        'width' => 'default',
                        'bordered' => true,
                        'slots' => [
                            'left' => [
                                [
                                    'id' => 'hdr-logo-default',
                                    'type' => 'logo',
                                    'settings' => [
                                        'showLogo' => true,
                                        'showTitle' => true,
                                        'logoHeight' => 36,
                                    ],
                                ],
                            ],
                            'center' => [],
                            'right' => [
                                [
                                    'id' => 'hdr-nav-default',
                                    'type' => 'nav',
                                    'settings' => [
                                        'style' => 'underline',
                                        'gap' => 'md',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'bottom' => [
                        'enabled' => true,
                        'bg' => 'muted',
                        'bgColor' => '#f8fafc',
                        'textColor' => 'auto',
                        'padding' => 'sm',
                        'width' => 'default',
                        'bordered' => true,
                        'slots' => [
                            'left' => [],
                            'center' => [],
                            'right' => [],
                        ],
                    ],
                ],
            ],
            'footer' => [
                'rows' => [
                    'top' => [
                        'enabled' => true,
                        'bg' => 'white',
                        'bgColor' => '#ffffff',
                        'textColor' => 'auto',
                        'padding' => 'md',
                        'width' => 'default',
                        'bordered' => true,
                        'slots' => [
                            'left' => [],
                            'center' => [],
                            'right' => [],
                        ],
                    ],
                    'main' => [
                        'enabled' => true,
                        'bg' => 'muted',
                        'bgColor' => '#f8fafc',
                        'textColor' => 'auto',
                        'padding' => 'md',
                        'width' => 'default',
                        'bordered' => true,
                        'slots' => [
                            'left' => [
                                [
                                    'id' => 'ftr-brand-default',
                                    'type' => 'brand',
                                    'settings' => [
                                        'showLogo' => false,
                                        'showName' => true,
                                        'description' => '',
                                        'showAddress' => true,
                                    ],
                                ],
                            ],
                            'center' => [],
                            'right' => [
                                [
                                    'id' => 'ftr-contact-default',
                                    'type' => 'contact',
                                    'settings' => [
                                        'heading' => '',
                                        'showEmail' => true,
                                        'showPhone' => true,
                                        'showAddress' => false,
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'bottom' => [
                        'enabled' => true,
                        'bg' => 'muted',
                        'bgColor' => '#f8fafc',
                        'textColor' => 'auto',
                        'padding' => 'sm',
                        'width' => 'default',
                        'bordered' => true,
                        'slots' => [
                            'left' => [
                                [
                                    'id' => 'ftr-copy-default',
                                    'type' => 'copyright',
                                    'settings' => [
                                        'text' => '© {year} {company}. Wszelkie prawa zastrzeżone.',
                                    ],
                                ],
                            ],
                            'center' => [],
                            'right' => [],
                        ],
                    ],
                ],
            ],
            'design' => [
                'identity' => [
                    'logo' => null,
                    'logoUrl' => '',
                    'favicon' => null,
                    'faviconUrl' => '',
                ],
                'colors' => [
                    'light' => [
                        'primary' => '#467099',
                        'secondary' => '#0f766e',
                        'background' => '#ffffff',
                        'surface' => '#f8fafc',
                        'text' => '#0f172a',
                        'muted' => '#475569',
                    ],
                    'darkMode' => [
                        'enabled' => true,
                        'defaultMode' => 'light',
                        'primary' => '#60a5fa',
                        'secondary' => '#2dd4bf',
                        'background' => '#0b1120',
                        'surface' => '#111827',
                        'text' => '#f8fafc',
                        'muted' => '#94a3b8',
                    ],
                ],
                'typography' => [
                    'body' => ['font' => 'Inter', 'size' => 16, 'lineHeight' => 1.65, 'weight' => '400'],
                    'h1' => ['font' => 'inherit', 'size' => 42, 'lineHeight' => 1.15, 'weight' => '700'],
                    'h2' => ['font' => 'inherit', 'size' => 32, 'lineHeight' => 1.2,  'weight' => '700'],
                    'h3' => ['font' => 'inherit', 'size' => 24, 'lineHeight' => 1.25, 'weight' => '700'],
                    'h4' => ['font' => 'inherit', 'size' => 20, 'lineHeight' => 1.35, 'weight' => '600'],
                    'h5' => ['font' => 'inherit', 'size' => 18, 'lineHeight' => 1.4,  'weight' => '600'],
                ],
            ],
        ];
    },

    'sanitizeHtml' => function (string $html): string {
        $clean = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? '';
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $clean) ?? '';
        return trim($clean);
    },

    'normalizeLayout' => function (array $input): array {
        $defaults = $this->defaultLayout();
        $allowedBg = ['white', 'muted', 'primary', 'dark', 'custom'];
        $allowedText = ['auto', 'light', 'dark'];
        $allowedPad = ['sm', 'md', 'lg'];
        $allowedWidth = ['default', 'wide', 'full'];
        $allowedHeaderWidgets = ['logo', 'nav', 'button', 'contact', 'html', 'social', 'theme_toggle', 'lang_switcher'];
        $allowedFooterWidgets = ['brand', 'menu', 'contact', 'html', 'social', 'button', 'copyright', 'theme_toggle', 'lang_switcher'];

        $sanitizeHex = static function ($raw, string $fallback): string {
            $s = trim((string) $raw);
            return preg_match('/^#[0-9a-fA-F]{6}$/', $s) ? strtolower($s) : $fallback;
        };

        $sanitizeUrl = static function ($raw, string $fallback = '#'): string {
            $u = trim((string) $raw);
            if ($u === '') {
                return $fallback;
            }
            if (preg_match('/^\s*(javascript|data|vbscript):/i', $u)) {
                return '#';
            }
            return $u;
        };

        $sanitizeWidget = function ($rawWidget, string $zone) use ($allowedHeaderWidgets, $allowedFooterWidgets, $sanitizeUrl): ?array {
            if (!is_array($rawWidget)) {
                return null;
            }
            $type = trim((string) ($rawWidget['type'] ?? ''));
            $allowed = $zone === 'header' ? $allowedHeaderWidgets : $allowedFooterWidgets;
            if (!in_array($type, $allowed, true)) {
                return null;
            }
            $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($rawWidget['id'] ?? ''));
            if ($id === '') {
                $id = $zone . '-' . $type . '-' . bin2hex(random_bytes(3));
            }
            $s = is_array($rawWidget['settings'] ?? null) ? $rawWidget['settings'] : [];
            $outSettings = [];

            switch ($type) {
                case 'logo':
                    $outSettings = [
                        'showLogo' => (bool) ($s['showLogo'] ?? true),
                        'showTitle' => (bool) ($s['showTitle'] ?? true),
                        'logoHeight' => max(20, min(80, (int) ($s['logoHeight'] ?? 36))),
                    ];
                    break;
                case 'nav':
                    $style = in_array($s['style'] ?? '', ['underline', 'pills', 'plain'], true) ? $s['style'] : 'underline';
                    $gap = in_array($s['gap'] ?? '', ['sm', 'md', 'lg'], true) ? $s['gap'] : 'md';
                    $outSettings = [
                        'style' => $style,
                        'gap' => $gap,
                    ];
                    break;
                case 'button':
                    $variant = in_array($s['variant'] ?? '', ['primary', 'outline', 'dark', 'light'], true) ? $s['variant'] : 'primary';
                    $outSettings = [
                        'heading' => trim(strip_tags((string) ($s['heading'] ?? ''))),
                        'text' => trim(strip_tags((string) ($s['text'] ?? 'Skontaktuj się'))) ?: 'Skontaktuj się',
                        'url' => $sanitizeUrl($s['url'] ?? '/kontakt', '/kontakt'),
                        'variant' => $variant,
                        'newTab' => (bool) ($s['newTab'] ?? false),
                    ];
                    break;
                case 'contact':
                    $outSettings = [
                        'heading' => trim(strip_tags((string) ($s['heading'] ?? ''))),
                        'showEmail' => (bool) ($s['showEmail'] ?? true),
                        'showPhone' => (bool) ($s['showPhone'] ?? true),
                        'showAddress' => (bool) ($s['showAddress'] ?? false),
                    ];
                    break;
                case 'html':
                    $outSettings = [
                        'heading' => trim(strip_tags((string) ($s['heading'] ?? ''))),
                        'content' => $this->sanitizeHtml((string) ($s['content'] ?? '')),
                    ];
                    break;
                case 'social':
                    $links = [];
                    if (is_array($s['links'] ?? null)) {
                        foreach ($s['links'] as $lnk) {
                            if (!is_array($lnk)) {
                                continue;
                            }
                            $net = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim((string) ($lnk['network'] ?? 'website'))));
                            $url = $sanitizeUrl($lnk['url'] ?? '', '');
                            if ($url !== '') {
                                $links[] = [
                                    'network' => $net ?: 'website',
                                    'label' => trim(strip_tags((string) ($lnk['label'] ?? ucfirst($net ?: 'Link')))),
                                    'url' => $url,
                                ];
                            }
                        }
                    }
                    $outSettings = [
                        'heading' => trim(strip_tags((string) ($s['heading'] ?? ''))),
                        'links' => array_slice($links, 0, 10),
                    ];
                    break;
                case 'brand':
                    $outSettings = [
                        'showLogo' => (bool) ($s['showLogo'] ?? false),
                        'showName' => (bool) ($s['showName'] ?? true),
                        'description' => trim(strip_tags((string) ($s['description'] ?? ''))),
                        'showAddress' => (bool) ($s['showAddress'] ?? true),
                    ];
                    break;
                case 'menu':
                    $source = in_array($s['source'] ?? '', ['auto', 'custom'], true) ? $s['source'] : 'auto';
                    $customLinks = [];
                    if (is_array($s['customLinks'] ?? null)) {
                        foreach ($s['customLinks'] as $lnk) {
                            if (!is_array($lnk)) {
                                continue;
                            }
                            $lbl = trim(strip_tags((string) ($lnk['label'] ?? '')));
                            $url = $sanitizeUrl($lnk['url'] ?? '', '');
                            if ($lbl !== '' && $url !== '') {
                                $customLinks[] = ['label' => $lbl, 'url' => $url];
                            }
                        }
                    }
                    $outSettings = [
                        'heading' => trim(strip_tags((string) ($s['heading'] ?? 'Nawigacja'))),
                        'source' => $source,
                        'customLinks' => array_slice($customLinks, 0, 15),
                    ];
                    break;
                case 'copyright':
                    $outSettings = [
                        'text' => trim(strip_tags((string) ($s['text'] ?? '© {year} {company}. Wszelkie prawa zastrzeżone.'))),
                    ];
                    break;
                case 'theme_toggle':
                    $outSettings = [
                        'showLabel' => (bool) ($s['showLabel'] ?? false),
                    ];
                    break;
                case 'lang_switcher':
                    $outSettings = [];
                    break;
            }

            return [
                'id' => $id,
                'type' => $type,
                'settings' => $outSettings,
            ];
        };

        $out = [];
        foreach (['header', 'footer'] as $zone) {
            $rawZone = is_array($input[$zone] ?? null) ? $input[$zone] : [];
            $defZone = $defaults[$zone];

            if ($zone === 'header') {
                $out[$zone]['sticky'] = isset($rawZone['sticky']) ? (bool) $rawZone['sticky'] : (bool) $defZone['sticky'];
            }

            $out[$zone]['rows'] = [];
            foreach (['top', 'main', 'bottom'] as $rowKey) {
                $defRow = $defZone['rows'][$rowKey];
                $rawRow = is_array($rawZone['rows'][$rowKey] ?? null) ? $rawZone['rows'][$rowKey] : [];

                $bg = in_array($rawRow['bg'] ?? '', $allowedBg, true) ? $rawRow['bg'] : $defRow['bg'];
                $rawText = (string) ($rawRow['textColor'] ?? $defRow['textColor']);
                $textColor = (in_array($rawText, $allowedText, true) || preg_match('/^#[0-9a-fA-F]{6}$/', $rawText))
                    ? $rawText
                    : $defRow['textColor'];

                $slots = ['left' => [], 'center' => [], 'right' => []];
                $hasRawSlots = is_array($rawRow['slots'] ?? null);

                foreach (['left', 'center', 'right'] as $slotKey) {
                    $sourceList = $hasRawSlots
                        ? (is_array($rawRow['slots'][$slotKey] ?? null) ? $rawRow['slots'][$slotKey] : [])
                        : $defRow['slots'][$slotKey];

                    foreach ($sourceList as $w) {
                        $cleanW = $sanitizeWidget($w, $zone);
                        if ($cleanW !== null) {
                            $slots[$slotKey][] = $cleanW;
                        }
                    }
                }

                $out[$zone]['rows'][$rowKey] = [
                    'enabled' => isset($rawRow['enabled']) ? (bool) $rawRow['enabled'] : (bool) $defRow['enabled'],
                    'bg' => $bg,
                    'bgColor' => $sanitizeHex($rawRow['bgColor'] ?? $defRow['bgColor'], $defRow['bgColor']),
                    'textColor' => $textColor,
                    'padding' => in_array($rawRow['padding'] ?? '', $allowedPad, true) ? $rawRow['padding'] : $defRow['padding'],
                    'width' => in_array($rawRow['width'] ?? '', $allowedWidth, true) ? $rawRow['width'] : $defRow['width'],
                    'bordered' => isset($rawRow['bordered']) ? (bool) $rawRow['bordered'] : (bool) $defRow['bordered'],
                    'slots' => $slots,
                ];
            }
        }

        $rawDesign = is_array($input['design'] ?? null) ? $input['design'] : [];
        $defDesign = $defaults['design'];

        $sanitizeAsset = static function ($rawAsset): mixed {
            if (is_array($rawAsset) && !empty($rawAsset['path'])) {
                return [
                    '_id' => (string) ($rawAsset['_id'] ?? ''),
                    'path' => (string) $rawAsset['path'],
                    'title' => (string) ($rawAsset['title'] ?? ''),
                    'mime' => (string) ($rawAsset['mime'] ?? ''),
                    'width' => isset($rawAsset['width']) ? (int) $rawAsset['width'] : null,
                    'height' => isset($rawAsset['height']) ? (int) $rawAsset['height'] : null,
                ];
            }
            if (is_string($rawAsset) && trim($rawAsset) !== '') {
                return trim($rawAsset);
            }
            return null;
        };

        $rawIdentity = is_array($rawDesign['identity'] ?? null) ? $rawDesign['identity'] : [];
        $rawColors = is_array($rawDesign['colors'] ?? null) ? $rawDesign['colors'] : [];
        $rawLight = is_array($rawColors['light'] ?? null) ? $rawColors['light'] : [];
        $rawDark = is_array($rawColors['darkMode'] ?? null) ? $rawColors['darkMode'] : [];
        $rawTypo = is_array($rawDesign['typography'] ?? null) ? $rawDesign['typography'] : [];

        $allowedWeights = ['300', '400', '500', '600', '700', '800'];
        $sanitizeFontName = static function ($raw, string $fallback): string {
            $clean = preg_replace('/[^a-zA-Z0-9\s\-_]/', '', trim((string) $raw));
            return $clean !== '' ? substr($clean, 0, 60) : $fallback;
        };

        $typoOut = [];
        foreach (['body', 'h1', 'h2', 'h3', 'h4', 'h5'] as $tKey) {
            $defT = $defDesign['typography'][$tKey];
            $inT = is_array($rawTypo[$tKey] ?? null) ? $rawTypo[$tKey] : [];
            $sz = (int) ($inT['size'] ?? $defT['size']);
            $lh = (float) ($inT['lineHeight'] ?? $defT['lineHeight']);
            $w = (string) ($inT['weight'] ?? $defT['weight']);
            $typoOut[$tKey] = [
                'font' => $sanitizeFontName($inT['font'] ?? $defT['font'], $defT['font']),
                'size' => max(12, min(88, $sz)),
                'lineHeight' => round(max(1.0, min(2.2, $lh)), 2),
                'weight' => in_array($w, $allowedWeights, true) ? $w : $defT['weight'],
            ];
        }

        $defaultMode = (string) ($rawDark['defaultMode'] ?? $defDesign['colors']['darkMode']['defaultMode']);
        if (!in_array($defaultMode, ['light', 'dark', 'system'], true)) {
            $defaultMode = 'light';
        }

        $out['design'] = [
            'identity' => [
                'logo' => $sanitizeAsset($rawIdentity['logo'] ?? null),
                'logoUrl' => $sanitizeUrl($rawIdentity['logoUrl'] ?? '', ''),
                'favicon' => $sanitizeAsset($rawIdentity['favicon'] ?? null),
                'faviconUrl' => $sanitizeUrl($rawIdentity['faviconUrl'] ?? '', ''),
            ],
            'colors' => [
                'light' => [
                    'primary' => $sanitizeHex($rawLight['primary'] ?? $defDesign['colors']['light']['primary'], $defDesign['colors']['light']['primary']),
                    'secondary' => $sanitizeHex($rawLight['secondary'] ?? $defDesign['colors']['light']['secondary'], $defDesign['colors']['light']['secondary']),
                    'background' => $sanitizeHex($rawLight['background'] ?? $defDesign['colors']['light']['background'], $defDesign['colors']['light']['background']),
                    'surface' => $sanitizeHex($rawLight['surface'] ?? $defDesign['colors']['light']['surface'], $defDesign['colors']['light']['surface']),
                    'text' => $sanitizeHex($rawLight['text'] ?? $defDesign['colors']['light']['text'], $defDesign['colors']['light']['text']),
                    'muted' => $sanitizeHex($rawLight['muted'] ?? $defDesign['colors']['light']['muted'], $defDesign['colors']['light']['muted']),
                ],
                'darkMode' => [
                    'enabled' => isset($rawDark['enabled']) ? (bool) $rawDark['enabled'] : (bool) $defDesign['colors']['darkMode']['enabled'],
                    'defaultMode' => $defaultMode,
                    'primary' => $sanitizeHex($rawDark['primary'] ?? $defDesign['colors']['darkMode']['primary'], $defDesign['colors']['darkMode']['primary']),
                    'secondary' => $sanitizeHex($rawDark['secondary'] ?? $defDesign['colors']['darkMode']['secondary'], $defDesign['colors']['darkMode']['secondary']),
                    'background' => $sanitizeHex($rawDark['background'] ?? $defDesign['colors']['darkMode']['background'], $defDesign['colors']['darkMode']['background']),
                    'surface' => $sanitizeHex($rawDark['surface'] ?? $defDesign['colors']['darkMode']['surface'], $defDesign['colors']['darkMode']['surface']),
                    'text' => $sanitizeHex($rawDark['text'] ?? $defDesign['colors']['darkMode']['text'], $defDesign['colors']['darkMode']['text']),
                    'muted' => $sanitizeHex($rawDark['muted'] ?? $defDesign['colors']['darkMode']['muted'], $defDesign['colors']['darkMode']['muted']),
                ],
            ],
            'typography' => $typoOut,
        ];

        return $out;
    },

    'layout' => function (): array {
        $file = $this->app->path('#storage:') . '/data/theme.layout.php';
        if (is_string($file) && is_file($file)) {
            $saved = @include($file);
            if (is_array($saved)) {
                return $this->normalizeLayout($saved);
            }
        }
        return $this->defaultLayout();
    },

    'saveLayout' => function (array $input): array {
        $normalized = $this->normalizeLayout($input);
        $dataDir = rtrim((string) $this->app->path('#storage:'), '/\\') . '/data';
        if (!is_dir($dataDir)) {
            @mkdir($dataDir, 0755, true);
        }

        $targetFile = $dataDir . '/theme.layout.php';
        $export = var_export($normalized, true);
        file_put_contents($targetFile, "<?php\nreturn {$export};\n", LOCK_EX);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($targetFile, true);
        }

        if (function_exists('bowtie_trigger_github_deploy')) {
            bowtie_trigger_github_deploy('themebuilder.update');
        }

        return $normalized;
    },

    'sitePreviewMeta' => function (): array {
        $cfgFile = dirname(__DIR__, 2) . '/config/config.php';
        $cfg = is_file($cfgFile) ? @include($cfgFile) : [];
        $meta = is_array($cfg['bowtie']['site_meta'] ?? null) ? $cfg['bowtie']['site_meta'] : [];

        $blogSettingsFile = rtrim((string) $this->app->path('#storage:'), '/\\') . '/data/blog.settings.php';
        $blogSaved = is_file($blogSettingsFile) ? @include($blogSettingsFile) : [];

        $pages = [];
        if (isset($this->app->modules['content']) || isset($this->app->helpers['content'])) {
            try {
                $rawPages = $this->app->module('content')->items('pages', ['filter' => ['_state' => 1]]);
                foreach ($rawPages as $p) {
                    $slug = trim((string) ($p['slug'] ?? ''), '/');
                    if ($slug !== '') {
                        $pages[] = [
                            'title' => (string) ($p['title'] ?? $slug),
                            'slug' => $slug,
                            'href' => $slug === 'home' ? '/' : '/' . $slug,
                        ];
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (is_dir(dirname(__DIR__) . '/Blog')) {
            $blogName = trim((string) ($blogSaved['type_name'] ?? '')) ?: 'Wpisy blogowe';
            $blogSlug = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim((string) ($blogSaved['slug'] ?? 'blog'))));
            $blogSlug = trim((string) $blogSlug, '-') ?: 'blog';
            if (!isset($blogSaved['show_in_nav']) || $blogSaved['show_in_nav']) {
                $pages[] = [
                    'title' => $blogName,
                    'slug' => $blogSlug,
                    'href' => '/' . $blogSlug,
                ];
            }
        }

        return [
            'company_name' => (string) ($meta['company_name'] ?? 'bowtieCMS'),
            'logo' => (string) ($meta['logo'] ?? ''),
            'primary_color' => (string) ($meta['primary_color'] ?? '#467099'),
            'contact' => [
                'email' => (string) ($meta['contact_email'] ?? ''),
                'phone' => (string) ($meta['contact_phone'] ?? ''),
                'address' => (string) ($meta['contact_address'] ?? ''),
            ],
            'nav_links' => $pages,
        ];
    },

    'syncRolesPermissions' => function (): void {
        if ($this->app->memory->get('bowtie.themebuilder_acl_v1')) {
            return;
        }
        $klientRole = $this->app->dataStorage->findOne('system/roles', ['appid' => 'klient']);
        if (is_array($klientRole) && empty($klientRole['permissions']['theme/builder'])) {
            $klientRole['permissions']['theme/builder'] = true;
            $klientRole['_modified'] = time();
            $this->app->dataStorage->save('system/roles', $klientRole);
            $this->app->memory->del('app.roles.permissions');
            if (isset($this->app->helpers['acl'])) {
                $this->app->helper('acl')->cache();
            }
        }
        $this->app->memory->set('bowtie.themebuilder_acl_v1', true);
    },

]);

$this->on('app.admin.init', function () {
    include __DIR__ . '/admin.php';
});

$this->on('app.api.request', function () {
    include __DIR__ . '/api.php';
});

$this->on('bootstrap', function () {
    $this->module('themebuilder')->syncRolesPermissions();
});

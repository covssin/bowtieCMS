<?php
/**
 * bowtieCMS — Moduł wpisów blogowych (Blog Addon)
 */

$this->module('blog')->extend([

    'defaultSettings' => function (): array {
        return [
            'type_name' => 'Wpisy blogowe',
            'singular_name' => 'Wpis',
            'slug' => 'blog',
            'show_in_nav' => true,
            'words_per_minute' => 200,
        ];
    },

    'settings' => function (): array {
        $defaults = $this->defaultSettings();
        $file = $this->app->path('#storage:') . '/data/blog.settings.php';
        $saved = (is_string($file) && is_file($file)) ? @include($file) : [];
        if (!is_array($saved)) {
            $saved = [];
        }

        $merged = array_merge($defaults, $saved);
        $merged['type_name'] = trim((string) ($merged['type_name'] ?? '')) ?: $defaults['type_name'];
        $merged['singular_name'] = trim((string) ($merged['singular_name'] ?? '')) ?: $defaults['singular_name'];
        $merged['slug'] = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim((string) ($merged['slug'] ?? ''))));
        $merged['slug'] = trim((string) $merged['slug'], '-') ?: $defaults['slug'];
        $merged['show_in_nav'] = (bool) ($merged['show_in_nav'] ?? true);
        $merged['words_per_minute'] = max(100, min(400, (int) ($merged['words_per_minute'] ?? 200)));

        return $merged;
    },

    'saveSettings' => function (array $input): array {
        $defaults = $this->defaultSettings();

        $typeName = trim(strip_tags((string) ($input['type_name'] ?? '')));
        if ($typeName === '') {
            $typeName = $defaults['type_name'];
        }
        if (function_exists('mb_substr')) {
            $typeName = mb_substr($typeName, 0, 80, 'UTF-8');
        } else {
            $typeName = substr($typeName, 0, 80);
        }

        $singularName = trim(strip_tags((string) ($input['singular_name'] ?? '')));
        if ($singularName === '') {
            $singularName = $defaults['singular_name'];
        }
        if (function_exists('mb_substr')) {
            $singularName = mb_substr($singularName, 0, 60, 'UTF-8');
        } else {
            $singularName = substr($singularName, 0, 60);
        }

        $slug = (string) ($input['slug'] ?? '');
        if ($slug === '' && function_exists('iconv')) {
            $translit = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $typeName);
            $slug = is_string($translit) ? $translit : $typeName;
        }
        $slug = strtolower(trim($slug));
        $slug = str_replace(['ł', 'Ł'], 'l', $slug);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string) $slug, '-');
        if ($slug === '' || in_array($slug, ['cms', 'api', 'storage', 'assets', 'admin'], true)) {
            $slug = $defaults['slug'];
        }

        $settings = [
            'type_name' => $typeName,
            'singular_name' => $singularName,
            'slug' => $slug,
            'show_in_nav' => (bool) ($input['show_in_nav'] ?? true),
            'words_per_minute' => max(100, min(400, (int) ($input['words_per_minute'] ?? 200))),
        ];

        $dataDir = rtrim((string) $this->app->path('#storage:'), '/\\') . '/data';
        if (!is_dir($dataDir)) {
            @mkdir($dataDir, 0755, true);
        }

        $targetFile = $dataDir . '/blog.settings.php';
        $export = var_export($settings, true);
        file_put_contents($targetFile, "<?php\nreturn {$export};\n", LOCK_EX);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($targetFile, true);
        }

        // Zaktualizuj etykiete modelu "posts", aby caly panel Cockpit uzywal nowej nazwy typu wpisu
        if (isset($this->app->helpers['content.model']) && $this->app->helper('content.model')->exists('posts')) {
            $this->app->helper('content.model')->update('posts', [
                'label' => $settings['type_name'],
                'info' => sprintf('Zarządzanie wpisami (%s) w serwisie', $settings['type_name']),
            ]);
        }

        if (function_exists('bowtie_trigger_github_deploy')) {
            bowtie_trigger_github_deploy('blog.settings.update');
        }

        return $settings;
    },

    'syncRolesPermissions' => function (): void {
        if ($this->app->memory->get('bowtie.blog_acl_v1')) {
            return;
        }
        $updated = false;
        $apiRole = $this->app->dataStorage->findOne('system/roles', ['appid' => 'bowtie_api']);
        if (is_array($apiRole) && empty($apiRole['permissions']['content/posts/read'])) {
            $apiRole['permissions']['content/posts/read'] = true;
            $apiRole['_modified'] = time();
            $this->app->dataStorage->save('system/roles', $apiRole);
            $updated = true;
        }
        $klientRole = $this->app->dataStorage->findOne('system/roles', ['appid' => 'klient']);
        if (is_array($klientRole) && empty($klientRole['permissions']['content/posts/read'])) {
            $klientRole['permissions']['content/posts/read'] = true;
            $klientRole['permissions']['content/posts/create'] = true;
            $klientRole['permissions']['content/posts/update'] = true;
            $klientRole['permissions']['content/posts/publish'] = true;
            $klientRole['permissions']['blog/settings'] = true;
            $klientRole['_modified'] = time();
            $this->app->dataStorage->save('system/roles', $klientRole);
            $updated = true;
        }
        if ($updated) {
            $this->app->memory->del('app.roles.permissions');
            if (isset($this->app->helpers['acl'])) {
                $this->app->helper('acl')->cache();
            }
        }
        $this->app->memory->set('bowtie.blog_acl_v1', true);
    },

]);

$this->on('app.admin.init', function () {
    include __DIR__ . '/admin.php';
});

$this->on('app.api.request', function () {
    include __DIR__ . '/api.php';
});

$this->on('bootstrap', function () {
    $this->module('blog')->syncRolesPermissions();
});

$this->on('content.item.save.before.posts', function (&$item, $isUpdate) {
    if (!is_array($item)) {
        return;
    }

    if (empty($item['publishedAt'])) {
        $item['publishedAt'] = date('Y-m-d');
    }

    if (empty($item['slug']) && !empty($item['title'])) {
        $item['slug'] = $this->helper('utils')->slugify((string) $item['title']);
    }
});

<?php

$this->bindClass('Blog\\Controller\\Blog', '/blog');

$this->on('app.layout.init', function () {
    if (!$this->helper('acl')->isAllowed('content/posts/read') && !$this->helper('acl')->isAllowed('blog/settings')) {
        return;
    }

    $blogSettings = $this->module('blog')->settings();

    $this->helper('menus')->addLink('modules', [
        'label'  => $blogSettings['type_name'],
        'icon'   => 'blog:icon.svg',
        'route'  => '/content/collection/items/posts',
        'active' => false,
        'group'  => 'Content',
        'prio'   => 2,
    ]);

    $currentRoute = (string) ($this->request->route ?? '');
    if (str_contains($currentRoute, '/content/collection/') && str_ends_with($currentRoute, '/posts')
        || str_contains($currentRoute, '/content/collection/item/posts')) {
        if ($this->helper('acl')->isAllowed('blog/settings') || $this->helper('acl')->isAllowed('content/posts/update')) {
            $isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
            $btnLabel = $isPl
                ? 'Typ wpisu: ' . $blogSettings['type_name'] . ' (Zmień)'
                : 'Post type: ' . $blogSettings['type_name'] . ' (Edit)';
            $href = $this->routeUrl('/blog/settings');
            $this->blocks['app.layout.header'][] = sprintf(
                '<a href="%s" class="kiss-button kiss-button-small kiss-margin-small-start" title="%s"><icon class="kiss-margin-xsmall-end">tune</icon><span>%s</span></a>',
                htmlspecialchars($href, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($btnLabel, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($btnLabel, ENT_QUOTES, 'UTF-8')
            );
        }
    }
});

$this->on('app.settings.collect', function ($settings) {
    $isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
    $settings['Moduły'][] = [
        'icon' => 'blog:icon.svg',
        'route' => '/blog/settings',
        'label' => $isPl ? 'Blog / Typ wpisu' : 'Blog / Post Type',
        'permission' => 'blog/settings',
    ];
});

$this->on('app.permissions.collect', function ($permissions) {
    $permissions['Blog'] = [
        'blog/settings' => 'Manage blog settings & Post Type Name',
    ];
});

// Panel boczny wpisu blogowego (z obsluga wersji jezykowych)
$this->on('content.collection.item.aside', function ($model) {
    if (!is_array($model) || ($model['name'] ?? '') !== 'posts') {
        return;
    }

    $blogSettings = $this->module('blog')->settings();
    $blogSlugPrefix = '/' . ltrim((string) ($blogSettings['slug'] ?? 'blog'), '/') . '/';
    $settingsUrl = $this->routeUrl('/blog/settings');
    ?>
    <bowtie-meta-panel
        :item="item"
        model-name="posts"
        singular-name="<?= htmlspecialchars((string) ($blogSettings['singular_name'] ?? 'Wpis'), ENT_QUOTES, 'UTF-8') ?>"
        blog-slug-prefix="<?= htmlspecialchars($blogSlugPrefix, ENT_QUOTES, 'UTF-8') ?>"
        blog-settings-url="<?= htmlspecialchars($settingsUrl, ENT_QUOTES, 'UTF-8') ?>"
    ></bowtie-meta-panel>
    <?php
});

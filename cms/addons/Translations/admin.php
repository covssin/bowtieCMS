<?php

$this->bindClass('Translations\\Controller\\Translations', '/translations');

$this->on('app.layout.init', function () {
    $isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');

    if ($this->helper('acl')->isAllowed('translations/manage')) {
        $this->helper('menus')->addLink('modules', [
            'label'  => $isPl ? 'Tłumaczenia' : 'Translations',
            'icon'   => 'translations:icon.svg',
            'route'  => '/translations',
            'active' => false,
            'group'  => 'Content',
            'prio'   => 3,
        ]);
    }

    // Udostepnij konfiguracje jezykow w calym panelu edycji wpisow i podstron
    $pub = $this->module('translations')->publicSettings();
    $clientCfg = [
        'defaultLocale' => $pub['default_locale'],
        'defaultName'   => $pub['default_name'],
        'languages'     => $this->module('translations')->enabledLanguages(),
        'provider'      => $pub['provider'],
        'isConfigured'  => $pub['is_configured'],
        'settingsUrl'   => $this->routeUrl('/translations'),
    ];

    $cfgJson = json_encode($clientCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $panelJs = json_encode($this->routeUrl('/translations-assets/bowtie-translations-panel.js'), JSON_UNESCAPED_SLASHES);
    $metaJs = json_encode($this->routeUrl('/translations-assets/bowtie-meta-panel.js'), JSON_UNESCAPED_SLASHES);

    $this->blocks['app.layout.head'][] = '<script>window.__bowtieTranslationsCfg = ' . $cfgJson . ';</script>';
    $this->blocks['app.layout.head'][] = '<script type="module">if(window.VueView){VueView.component("bowtie-translations-panel",' . $panelJs . ');VueView.component("bowtie-meta-panel",' . $metaJs . ');}</script>';

    $currentRoute = (string) ($this->request->route ?? '');
    if ((str_contains($currentRoute, '/content/collection/') && (str_ends_with($currentRoute, '/posts') || str_ends_with($currentRoute, '/pages')))
        || str_contains($currentRoute, '/content/collection/item/posts')
        || str_contains($currentRoute, '/content/collection/item/pages')) {
        if ($this->helper('acl')->isAllowed('translations/manage')) {
            $btnLabel = $isPl ? 'Języki i API tłumaczeń' : 'Translation Languages & API';
            $href = $this->routeUrl('/translations');
            $this->blocks['app.layout.header'][] = sprintf(
                '<a href="%s" class="kiss-button kiss-button-small kiss-margin-small-start" title="%s"><icon class="kiss-margin-xsmall-end">translate</icon><span>%s</span></a>',
                htmlspecialchars($href, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($btnLabel, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($btnLabel, ENT_QUOTES, 'UTF-8')
            );
        }
    }
});

$this->bind('/translations-assets/bowtie-translations-panel.js', function () {
    $this->helper('session')->close();
    $this->response->mime = 'js';
    $file = __DIR__ . '/assets/bowtie-translations-panel.js';
    return is_file($file) ? file_get_contents($file) : '';
});

$this->bind('/translations-assets/bowtie-meta-panel.js', function () {
    $this->helper('session')->close();
    $this->response->mime = 'js';
    return "import { BowtieMetaPanel } from './bowtie-translations-panel.js';\nexport default BowtieMetaPanel;\n";
});

$this->on('app.settings.collect', function ($settings) {
    $isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
    $settings['Moduły'][] = [
        'icon' => 'translations:icon.svg',
        'route' => '/translations',
        'label' => $isPl ? 'Tłumaczenia (AI / DeepL)' : 'Translations (AI / DeepL)',
        'permission' => 'translations/manage',
    ];
});

$this->on('app.permissions.collect', function ($permissions) {
    $permissions['Translations'] = [
        'translations/manage' => 'Manage languages and translation API keys (OpenAI / DeepL)',
    ];
});

// Panel wersji jezykowych + automatycznego tlumaczenia w edytorze podstron i wpisow
$this->on('content.collection.item.aside', function ($model) {
    if (!is_array($model) || !in_array(($model['name'] ?? ''), ['posts', 'pages'], true)) {
        return;
    }
    ?>
    <bowtie-translations-panel :item="item" :model-name="model.name" style="order:1;"></bowtie-translations-panel>
    <?php
});

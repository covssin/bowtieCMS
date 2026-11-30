<?php

$this->bindClass('ThemeBuilder\\Controller\\Builder', '/theme-builder');

$this->on('app.layout.init', function () {
    if (!$this->helper('acl')->isAllowed('theme/builder')) {
        return;
    }

    $isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');

    $this->helper('menus')->addLink('modules', [
        'label'  => $isPl ? 'Nagłówek i stopka' : 'Header & Footer',
        'icon'   => 'themebuilder:icon.svg',
        'route'  => '/theme-builder',
        'active' => false,
        'group'  => 'Appearance',
        'prio'   => 2,
    ]);
});

$this->on('app.settings.collect', function ($settings) {
    $isPl = str_starts_with((string) $this->helper('i18n')->locale, 'pl');
    $settings['Moduły'][] = [
        'icon' => 'themebuilder:icon.svg',
        'route' => '/theme-builder',
        'label' => $isPl ? 'Nagłówek i stopka' : 'Header & Footer',
        'permission' => 'theme/builder',
    ];
});

$this->on('app.permissions.collect', function ($permissions) {
    $permissions['Theme Builder'] = [
        'theme/builder' => 'Customize Header, Footer & Site Appearance',
    ];
});

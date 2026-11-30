<?php
/**
 * bowtieCMS — REST API endpointy modułu ThemeBuilder (Header & Footer)
 */

$this->on('restApi.config', function ($restApi) {
    $restApi->addEndPoint('/theme/layout', [
        'GET' => function ($params, $app) {
            return $app->module('themebuilder')->layout();
        },
    ]);
});

<?php
/**
 * bowtieCMS — Publiczne / REST API endpointy modułu Blog
 */

$this->on('restApi.config', function ($restApi) {
    $restApi->addEndPoint('/blog/settings', [
        'GET' => function ($params, $app) {
            return $app->module('blog')->settings();
        },
    ]);
});

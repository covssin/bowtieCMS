<?php

namespace ThemeBuilder\Controller;

use App\Controller\App;

class Builder extends App {

    protected function before() {
        if (!$this->isAllowed('theme/builder')) {
            return $this->stop(401);
        }
    }

    public function index() {
        $layout = $this->module('themebuilder')->layout();
        $defaults = $this->module('themebuilder')->defaultLayout();
        $sitePreview = $this->module('themebuilder')->sitePreviewMeta();
        return $this->render('themebuilder:views/builder.php', compact('layout', 'defaults', 'sitePreview'));
    }

    public function save() {
        $this->hasValidCsrfToken(true);

        $payload = $this->param('layout');
        if (!is_array($payload)) {
            return $this->stop(['error' => 'Invalid layout payload'], 412);
        }

        $layout = $this->module('themebuilder')->saveLayout($payload);
        return ['layout' => $layout];
    }

    public function reset() {
        $this->hasValidCsrfToken(true);

        $defaults = $this->module('themebuilder')->defaultLayout();
        $layout = $this->module('themebuilder')->saveLayout($defaults);
        return ['layout' => $layout];
    }
}

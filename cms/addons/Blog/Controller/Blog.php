<?php

namespace Blog\Controller;

use App\Controller\App;

class Blog extends App {

    protected function before() {
        if (!$this->isAllowed('blog/settings') && !$this->isAllowed('content/posts/update')) {
            return $this->stop(401);
        }
    }

    public function index() {
        $this->reroute('/blog/settings');
    }

    public function settings() {
        $settings = $this->module('blog')->settings();
        return $this->render('blog:views/settings.php', compact('settings'));
    }

    public function save() {
        $this->hasValidCsrfToken(true);

        $input = $this->param('settings');
        if (!is_array($input)) {
            return $this->stop(['error' => 'Invalid settings payload'], 412);
        }

        $settings = $this->module('blog')->saveSettings($input);
        return ['settings' => $settings];
    }
}

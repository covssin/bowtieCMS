<?php

namespace Translations\Controller;

use App\Controller\App;

class Translations extends App {

    protected function before() {
        $action = strtolower((string) ($this->app->request->route ?? ''));
        if (str_starts_with($action, '/translations/translateitem')) {
            if (!$this->isAllowed('translations/manage')
                && !$this->isAllowed('content/posts/update')
                && !$this->isAllowed('content/pages/update')) {
                return $this->stop(401);
            }
            return;
        }

        if (!$this->isAllowed('translations/manage')) {
            return $this->stop(401);
        }
    }

    public function index() {
        $settings = $this->module('translations')->publicSettings();
        return $this->render('translations:views/settings.php', compact('settings'));
    }

    public function save() {
        $this->hasValidCsrfToken(true);

        $input = $this->param('settings');
        if (!is_array($input)) {
            return $this->stop(['error' => 'Invalid settings payload'], 412);
        }

        $settings = $this->module('translations')->saveSettings($input);
        return ['settings' => $settings];
    }

    public function testApi() {
        $this->hasValidCsrfToken(true);

        $input = $this->param('settings');
        $settings = $this->module('translations')->settings();

        if (is_array($input)) {
            if (!empty($input['provider']) && in_array($input['provider'], ['openai', 'deepl'], true)) {
                $settings['provider'] = $input['provider'];
            }
            if (isset($input['openai_api_key']) && is_string($input['openai_api_key']) && trim($input['openai_api_key']) !== '') {
                $settings['openai_api_key'] = trim($input['openai_api_key']);
            }
            if (!empty($input['openai_model']) && is_string($input['openai_model'])) {
                $settings['openai_model'] = trim($input['openai_model']);
            }
            if (!empty($input['openai_base_url']) && is_string($input['openai_base_url'])) {
                $settings['openai_base_url'] = rtrim(trim($input['openai_base_url']), '/');
            }
            if (isset($input['deepl_api_key']) && is_string($input['deepl_api_key']) && trim($input['deepl_api_key']) !== '') {
                $settings['deepl_api_key'] = trim($input['deepl_api_key']);
            }
            if (!empty($input['deepl_plan']) && in_array($input['deepl_plan'], ['auto', 'free', 'pro'], true)) {
                $settings['deepl_plan'] = $input['deepl_plan'];
            }
        }

        $targetLang = (string) ($settings['languages'][0]['code'] ?? 'en');
        $sourceLang = (string) ($settings['default_locale'] ?? 'pl');

        try {
            $res = $this->module('translations')->translateStrings(
                ['Witaj świecie, tłumaczenie przez API działa poprawnie!'],
                $sourceLang,
                $targetLang,
                $settings
            );
            return [
                'ok' => true,
                'provider' => $settings['provider'],
                'sample' => (string) ($res[0] ?? ''),
                'target' => $targetLang,
            ];
        } catch (\Throwable $e) {
            return $this->stop(['error' => $e->getMessage()], 422);
        }
    }

    public function translateItem() {
        $this->hasValidCsrfToken(true);

        $modelName = trim((string) $this->param('model', 'posts'));
        if (!in_array($modelName, ['posts', 'pages'], true)) {
            return $this->stop(['error' => 'Unsupported model for translation'], 412);
        }

        if (!$this->isAllowed("content/{$modelName}/update") && !$this->isAllowed("content/{$modelName}/create") && !$this->isAllowed('translations/manage')) {
            return $this->stop(401);
        }

        $targetLang = trim((string) $this->param('targetLang', ''));
        $item = $this->param('item');

        if ($targetLang === '' || !is_array($item)) {
            return $this->stop(['error' => 'Missing target language or item payload'], 412);
        }

        try {
            $result = $this->module('translations')->translateContentItem($item, $modelName, $targetLang);
            return [
                'ok' => true,
                'translation' => $result,
            ];
        } catch (\Throwable $e) {
            return $this->stop(['error' => $e->getMessage()], 422);
        }
    }
}

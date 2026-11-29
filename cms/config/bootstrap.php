<?php
/**
 * bowtieCMS — Cockpit CMS v2 bootstrap hook.
 * Wysyla repository_dispatch (bowtie-update) do GitHub Actions po zapisie lub usunieciu wpisu
 * z 15-sekundowym mechanizmem debounce i 3-sekundowym limitem czasu HTTP.
 */

if (!function_exists('bowtie_trigger_github_deploy')) {
    function bowtie_trigger_github_deploy(string $eventName = 'content.update'): void
    {
        $configFile = __DIR__ . '/config.php';
        if (!is_file($configFile)) {
            return;
        }

        $config = require $configFile;
        $bowtie = is_array($config) ? ($config['bowtie'] ?? []) : [];

        $repo = trim((string) ($bowtie['github_repo'] ?? ''));
        $pat = trim((string) ($bowtie['github_pat'] ?? ''));

        if ($repo === '' || $pat === '') {
            return;
        }

        $debounceSeconds = 15;
        $storageDir = dirname(__DIR__) . '/storage';
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0755, true);
        }

        $lockFile = $storageDir . '/.last_dispatch';
        $fp = @fopen($lockFile, 'c+');
        if ($fp !== false) {
            if (@flock($fp, LOCK_EX)) {
                $raw = stream_get_contents($fp);
                $lastDispatch = is_string($raw) ? (int) trim($raw) : 0;
                $now = time();

                if ($lastDispatch > 0 && ($now - $lastDispatch) < $debounceSeconds) {
                    @flock($fp, LOCK_UN);
                    @fclose($fp);
                    return;
                }

                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, (string) $now);
                fflush($fp);
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }

        $url = sprintf('https://api.github.com/repos/%s/dispatches', $repo);
        $payload = json_encode([
            'event_type' => 'bowtie-update',
            'client_payload' => [
                'source' => 'cockpit',
                'event' => $eventName,
                'timestamp' => gmdate('c'),
            ],
        ], JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            return;
        }

        $headers = [
            'Accept: application/vnd.github+json',
            'Authorization: Bearer ' . $pat,
            'X-GitHub-Api-Version: 2022-11-28',
            'User-Agent: bowtieCMS-webhook/1.0',
            'Content-Type: application/json',
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT => 3,
                ]);
                $response = curl_exec($ch);
                $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);

                if ($response === false || $statusCode >= 400) {
                    error_log(sprintf('[bowtieCMS] GitHub dispatch failed (HTTP %d): %s', $statusCode, $error ?: (string) $response));
                }
                return;
            }
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $payload,
                'timeout' => 3,
                'ignore_errors' => true,
            ],
        ]);
        @file_get_contents($url, false, $context);
    }
}

if (isset($app) && is_object($app) && method_exists($app, 'on')) {
    $app->on('content.item.save', static function () {
        bowtie_trigger_github_deploy('content.item.save');
    });

    $app->on('content.remove.before', static function () {
        bowtie_trigger_github_deploy('content.remove.before');
    });

    $app->on('content.item.remove', static function () {
        bowtie_trigger_github_deploy('content.item.remove');
    });

    $app->on('content.items.remove', static function () {
        bowtie_trigger_github_deploy('content.items.remove');
    });
}

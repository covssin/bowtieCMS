<?php
/**
 * Narzedzie CLI do generowania szablonu .pot oraz kompilacji plikow .po -> App.php.
 * Uzycie:
 *   php cms/config/i18n-cli.php pot
 *   php cms/config/i18n-cli.php compile pl [Polski]
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require __DIR__ . '/i18n/pot-helper.php';

$cmsDir = dirname(__DIR__);
$action = $argv[1] ?? 'help';

if ($action === 'pot') {
    $out = $cmsDir . '/config/i18n/bowtiecms.pot';
    $count = bowtie_generate_pot($cmsDir, $out);
    fwrite(STDOUT, "Wygenerowano {$out} ({$count} fraz).\n");
    exit(0);
}

if ($action === 'compile') {
    $locale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($argv[2] ?? ''));
    if ($locale === '') {
        fwrite(STDERR, "Podaj kod jezyka, np.: php cms/config/i18n-cli.php compile pl Polski\n");
        exit(1);
    }

    $poPath = $cmsDir . "/config/i18n/{$locale}/{$locale}.po";
    if (!is_file($poPath)) {
        $poPath = $cmsDir . "/config/i18n/{$locale}.po";
    }
    if (!is_file($poPath)) {
        fwrite(STDERR, "Nie znaleziono pliku .po dla jezyka '{$locale}'.\n");
        exit(1);
    }

    $langName = trim((string) ($argv[3] ?? ''));
    $outPhp = $cmsDir . "/config/i18n/{$locale}/App.php";
    $count = bowtie_compile_po_to_php($poPath, $outPhp, $langName);
    fwrite(STDOUT, "Skompilowano {$poPath} -> {$outPhp} ({$count} tlumaczen).\n");
    exit(0);
}

fwrite(STDOUT, "Dostepne komendy:\n  php cms/config/i18n-cli.php pot\n  php cms/config/i18n-cli.php compile <locale> [NazwaJezyka]\n");

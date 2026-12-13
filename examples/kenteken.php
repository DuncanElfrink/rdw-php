<?php

/**
 * Voorbeeld: php examples/kenteken.php 16-RSL-9
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use DuncanElfrink\Rdw\Exception\RdwException;
use DuncanElfrink\Rdw\Rdw;

$invoer = $argv[1] ?? '16-RSL-9';

try {
    $auto = (new Rdw())->zoek($invoer);
} catch (RdwException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

if ($auto === null) {
    echo "Geen voertuig gevonden voor {$invoer}." . PHP_EOL;
    exit(0);
}

$apk = $auto->apkVervaldatum();

printf(
    <<<TXT
    🚗 %s  (%s)
    ────────────────────────────────
    Soort        %s, %s
    Bouwjaar     %s%s
    Brandstof    %s
    Vermogen     %s
    Kleur        %s
    APK tot      %s
    Terugroep    %s

    TXT,
    $auto->merkEnModel(),
    $auto->kenteken(),
    $auto->voertuigsoort() ?? '-',
    $auto->inrichting() ?? '-',
    $auto->bouwjaar() ?? '-',
    $auto->isImport() ? ' (import)' : '',
    $auto->brandstof() ?? '-',
    $auto->vermogenKw() ? sprintf('%d kW / %d pk', $auto->vermogenKw(), $auto->vermogenPk()) : '-',
    ucfirst(strtolower($auto->kleur() ?? '-')),
    $apk ? $apk->format('d-m-Y') . ($auto->apkVerlopen() ? ' ⚠️ verlopen' : sprintf(' (nog %d dagen)', $auto->dagenTotApk())) : '-',
    $auto->heeftOpenstaandeTerugroepactie() ? '⚠️ ja' : 'nee',
);

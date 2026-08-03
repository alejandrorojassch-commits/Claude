<?php

declare(strict_types=1);

require __DIR__ . '/RunExtractor.php';

use RunQrReader\RunExtractor;

/**
 * Uso:
 *   php extract-run.php "RUN;12345678-5;PEREZ;JUAN;1990-01-01"
 *   echo "RUN;12345678-5;PEREZ;JUAN" | php extract-run.php
 */

$text = $argv[1] ?? stream_get_contents(STDIN);

if ($text === false || trim((string) $text) === '') {
    fwrite(STDERR, "Uso: php extract-run.php \"<texto del QR>\"  (o pásalo por STDIN)\n");
    exit(1);
}

$result = RunExtractor::extract((string) $text);

if ($result->run === null) {
    fwrite(STDERR, "No se encontró un RUN válido en el texto entregado.\n");
    exit(1);
}

echo $result->run, PHP_EOL;

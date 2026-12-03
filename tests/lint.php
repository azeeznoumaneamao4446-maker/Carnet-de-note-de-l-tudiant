<?php

declare(strict_types=1);

$dossiers = [
    dirname(__DIR__) . '/src',
    dirname(__DIR__) . '/public/api',
    __DIR__,
];

$erreurs = 0;
$count = 0;

foreach ($dossiers as $dossier) {
    if (!is_dir($dossier)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier));
    foreach ($it as $fichier) {
        if ($fichier->isFile() && $fichier->getExtension() === 'php') {
            $chemin = $fichier->getRealPath();
            $sortie = [];
            $code = 0;
            exec('php -l ' . escapeshellarg($chemin) . ' 2>&1', $sortie, $code);
            $count++;
            if ($code !== 0) {
                fwrite(STDERR, "[LINT FAIL] $chemin : " . implode("\n", $sortie) . "\n");
                $erreurs++;
            } else {
                echo "[LINT OK] $chemin\n";
            }
        }
    }
}

echo "Fichiers PHP analysés : $count\n";
exit($erreurs > 0 ? 1 : 0);
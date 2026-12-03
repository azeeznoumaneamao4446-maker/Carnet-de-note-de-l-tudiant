<?php
// Vérifie la syntaxe de tous les fichiers PHP du projet (php -l).
$racine = dirname(__DIR__);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($racine, FilesystemIterator::SKIP_DOTS));
$echecs = 0;
foreach ($it as $f) {
    if ($f->getExtension() !== 'php' || str_contains($f->getPathname(), '/vendor/')) continue;
    exec('php -l ' . escapeshellarg($f->getPathname()) . ' 2>&1', $out, $code);
    echo ($code === 0 ? 'OK   ' : 'FAIL ') . substr($f->getPathname(), strlen($racine) + 1) . PHP_EOL;
    if ($code !== 0) $echecs++;
}
exit($echecs ? 1 : 0);

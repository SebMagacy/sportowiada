<?php
declare(strict_types=1);

// Audyt wielkości liter w odwołaniach do widoków Blade.
// Linux rozróżnia 'Panel.Dashboard' i 'panel.dashboard'; Windows nie.

$root = dirname(__DIR__, 2);
$viewsRoot = "$root/resources/views";

if (!is_dir($viewsRoot)) {
    echo "Brak katalogu resources/views — pomijam.\n";
    exit(0);
}

$dostepne = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($viewsRoot, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $plik) {
    if (!$plik->isFile() || !str_ends_with($plik->getFilename(), '.blade.php')) {
        continue;
    }
    $wzgledna = substr($plik->getPathname(), strlen($viewsRoot) + 1, -10);
    $dostepne[str_replace(DIRECTORY_SEPARATOR, '.', $wzgledna)] = true;
}

$maleLitery = [];
foreach (array_keys($dostepne) as $nazwa) {
    $maleLitery[strtolower($nazwa)] = $nazwa;
}

$doPrzeszukania = [];
foreach (['app', 'resources/views', 'routes'] as $katalog) {
    $sciezka = "$root/$katalog";
    if (!is_dir($sciezka)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sciezka, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $plik) {
        if ($plik->isFile() && preg_match('/\.(php|blade\.php)$/', $plik->getFilename())) {
            $doPrzeszukania[] = $plik->getPathname();
        }
    }
}

$problemy = [];
$sprawdzone = 0;

foreach ($doPrzeszukania as $plik) {
    $tresc = file_get_contents($plik);
    preg_match_all(
        '/(?:view|@include|@extends|@component|@each)\(\s*[\'"]([a-zA-Z0-9_.\-\/]+)[\'"]/',
        $tresc,
        $trafienia
    );
    foreach ($trafienia[1] as $nazwa) {
        $nazwa = str_replace('/', '.', $nazwa);
        $sprawdzone++;
        if (isset($dostepne[$nazwa])) {
            continue;
        }
        $rel = substr($plik, strlen($root) + 1);
        if (isset($maleLitery[strtolower($nazwa)])) {
            $problemy[] = "WIELKOŚĆ  $rel — '$nazwa' vs plik '{$maleLitery[strtolower($nazwa)]}'";
        }
    }
}

echo "Sprawdzonych odwołań do widoków: $sprawdzone\n";

if ($problemy === []) {
    echo "OK — brak rozjazdów wielkości liter w widokach.\n";
    exit(0);
}

foreach ($problemy as $p) {
    echo $p, "\n";
}
exit(1);

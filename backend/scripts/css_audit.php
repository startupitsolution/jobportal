<?php
$css = file_get_contents('public/css/app.css');
// collect defined classes
preg_match_all('/\.([a-zA-Z][a-zA-Z0-9_-]*)/', $css, $m);
$defined = array_unique($m[1]);
$used = [];
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('resources/views'));
foreach ($rii as $f) {
    if ($f->getExtension() !== 'php') continue;
    $c = file_get_contents($f->getPathname());
    if (preg_match_all('/class="([^"]+)"/', $c, $mm)) {
        foreach ($mm[1] as $cls) {
            foreach (preg_split('/\s+/', $cls) as $tok) {
                $tok = trim($tok);
                if ($tok === '' || str_contains($tok, '{{') || str_contains($tok, '->') || str_contains($tok, '@')) continue;
                if (str_starts_with($tok, 'status-') || str_starts_with($tok, 'badge-')) continue;
                $used[$tok][$f->getFilename()] = true;
            }
        }
    }
}
$missing = [];
foreach ($used as $cls => $files) {
    if (!in_array($cls, $defined)) $missing[$cls] = array_keys($files);
}
ksort($missing);
foreach ($missing as $cls => $files) {
    echo $cls . '  [' . implode(',', array_slice($files,0,3)) . (count($files)>3?'...':'') . "]\n";
}

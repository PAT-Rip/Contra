<?php
$zip = new ZipArchive();
if ($zip->open($argv[1]) === true) {
    $xml = $zip->getFromName('word/document.xml');
    preg_match_all('/\$\{([a-zA-Z0-9_]+)\}/', $xml, $m);
    print_r(array_unique($m[1]));
    $zip->close();
}
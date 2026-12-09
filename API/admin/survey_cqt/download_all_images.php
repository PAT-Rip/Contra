<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
$access = $_SESSION['access'] ?? '';
if (empty($_SESSION['user_id']) || $access !== 'Admin (CQT)') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$rootDir = realpath(__DIR__ . '/../../../');
if ($rootDir === false) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Root path tidak ditemukan']);
    exit;
}

$allFolders = ['image_fat', 'image_ktp', 'image_selfie'];

$requested = $_GET['folder'] ?? '';
$folders = ($requested !== '' && in_array($requested, $allFolders, true))
    ? [$requested]
    : $allFolders;

$dataDir = $rootDir . '/data';
$validFolders = [];
foreach ($folders as $f) {
    $path = realpath($dataDir . '/' . $f);
    if ($path !== false && strpos($path, realpath($dataDir)) === 0 && is_dir($path)) {
        $validFolders[$f] = $path;
    }
}

if (empty($validFolders)) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Folder gambar tidak ditemukan di server']);
    exit;
}

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ekstensi ZipArchive tidak tersedia di server']);
    exit;
}

$tmpZip = tempnam(sys_get_temp_dir(), 'cqt_images_');
$zip = new ZipArchive();
if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Gagal membuat file zip']);
    exit;
}

$fileCount = 0;
foreach ($validFolders as $folderName => $folderPath) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folderPath, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) continue;
        $realPath  = $file->getRealPath();
        // Simpan di dalam zip dengan struktur: image_fat/xxx.jpg, image_ktp/yyy.jpg, dst.
        $localName = $folderName . '/' . substr($realPath, strlen($folderPath) + 1);
        $localName = str_replace('\\', '/', $localName);
        $zip->addFile($realPath, $localName);
        $fileCount++;
    }
}

$zip->close();

if ($fileCount === 0) {
    unlink($tmpZip);
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Tidak ada gambar ditemukan untuk didownload']);
    exit;
}

$zipName = ($requested !== '' && isset($validFolders[$requested]))
    ? $requested . '_' . date('Ymd_His') . '.zip'
    : 'survey_cqt_images_' . date('Ymd_His') . '.zip';

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zipName . '"');
header('Content-Length: ' . filesize($tmpZip));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($tmpZip);
unlink($tmpZip);
exit;
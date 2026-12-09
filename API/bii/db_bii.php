<?php
/**
 * Koneksi database untuk API Relokasi BII.
 * Lokasi: API/bii/db_bii.php
 *
 * Isi kredensial di bawah (sama dengan database yang berisi tabel master_bii & progress_bii).
 */

// Cegah file ini dibuka langsung dari browser
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit;
}

$DB_HOST = 'localhost';
$DB_NAME = 'NAMA_DATABASE';
$DB_USER = 'USERNAME';
$DB_PASS = 'PASSWORD';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    $pdo = null;
    $GLOBALS['bii_db_error'] = $e->getMessage();
}
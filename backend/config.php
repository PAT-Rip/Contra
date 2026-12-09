<?php
$host = "80.43.1.36";
$user = "splc1429_cp_nro";
$pass = "SoLID12!@";
$db   = "splc1429_master_nro";
$port = 3306;

$conn_mysql = mysqli_connect($host, $user, $pass, $db, $port);

if (!$conn_mysql) {
    // Tampilkan error dalam format JSON agar tidak merusak response
    header('Content-Type: application/json');
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal: ' . mysqli_connect_error()
    ]));
}

mysqli_set_charset($conn_mysql, 'utf8mb4');
<?php
// ──────────────────────────────────────────────────────────────────────
//  API/admin/get_vendor_user.php
//  Khusus untuk form "Add/Edit User" di user_survey.php — JANGAN bentrok
//  dengan get_vendors.php yang sudah dipakai untuk keperluan lain (BAST).
//  Menghitung daftar vendor untuk dropdown/radio "Add User":
//    - both : vendor ada di master_ld_b2s DAN master_ld_rbl
//    - b2s  : vendor ada di master_ld_b2s TAPI TIDAK ada di master_ld_rbl
//    - rbl  : vendor ada di master_ld_rbl TAPI TIDAK ada di master_ld_b2s
// ──────────────────────────────────────────────────────────────────────

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 300);
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

/**
 * Ambil distinct vendor dari sebuah tabel.
 * Nama tabel selalu berasal dari konstanta internal (bukan input user),
 * jadi aman diselipkan langsung ke SQL tanpa prepared statement.
 */
function distinct_vendors($conn, $table)
{
    $vendors = [];
    $result = mysqli_query($conn, "SELECT DISTINCT vendor FROM `$table` WHERE vendor IS NOT NULL AND vendor NOT IN ('0', '', 'NY ASSIGN')");
    if (!$result) {
        throw new Exception("Query error on $table: " . mysqli_error($conn));
    }
    while ($row = mysqli_fetch_assoc($result)) {
        $vendors[] = $row['vendor'];
    }
    mysqli_free_result($result);
    return $vendors;
}

// ── Khusus User Closure ──────────────────────────────────────────────
// Daftar vendor Closure = distinct master_rbl.contractor_activation,
// kolom yang dipakai halaman Survey Closure sebagai identitas vendor.
$category = trim($_GET['category'] ?? $_POST['category'] ?? 'Survey');
if ($category === 'Closure') {
    $closureVendors = [];
    $result = mysqli_query(
        $conn_mysql,
        "SELECT DISTINCT contractor_activation AS vendor
           FROM master_rbl
          WHERE contractor_activation IS NOT NULL
            AND contractor_activation NOT IN ('0', '', 'NY ASSIGN')
          ORDER BY contractor_activation ASC"
    );
    if ($result === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => mysqli_error($conn_mysql)]);
        mysqli_close($conn_mysql);
        exit;
    }
    while ($row = mysqli_fetch_assoc($result)) {
        $closureVendors[] = $row['vendor'];
    }
    mysqli_free_result($result);

    echo json_encode([
        'success' => true,
        'vendors' => ['closure' => $closureVendors],
    ]);
    mysqli_close($conn_mysql);
    exit;
}

try {
    $b2sVendors = distinct_vendors($conn_mysql, 'master_ld_b2s');
    $rblVendors = distinct_vendors($conn_mysql, 'master_ld_rbl');

    $bothVendors = array_values(array_intersect($b2sVendors, $rblVendors));
    $b2sOnly     = array_values(array_diff($b2sVendors, $rblVendors));
    $rblOnly     = array_values(array_diff($rblVendors, $b2sVendors));

    sort($bothVendors);
    sort($b2sOnly);
    sort($rblOnly);

    echo json_encode([
        'success' => true,
        'vendors' => [
            'b2s'  => $b2sOnly,
            'rbl'  => $rblOnly,
            'both' => $bothVendors,
        ],
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($conn_mysql);

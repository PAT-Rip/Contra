<?php
// ── DIAGNOSTIK SEMENTARA: tampilkan fatal error PHP sebagai JSON ───────
// Hapus blok ini setelah penyebab error ketemu (jangan dibiarkan di produksi).
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
        error_log('[wo_api fatal] ' . $e['message'] . ' @ ' . $e['file'] . ':' . $e['line']);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json');
        }
        echo json_encode([
            'success' => false,
            'message' => 'Fatal: ' . $e['message'] . ' @ ' . basename($e['file']) . ':' . $e['line'],
        ]);
    }
});
// ──────────────────────────────────────────────────────────────────────
//  CONNECTOR: wo_api.php
//  Sama seperti survey_b2s.php → routing berdasarkan ?action=, lalu
//  meneruskan ke file action terkait (get_master_data.php / submit.php)
// ──────────────────────────────────────────────────────────────────────

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);       // cookie hilang saat browser ditutup
ini_set('session.gc_maxlifetime', 1800);     // 30 menit idle di server
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

header('Content-Type: application/json');

// Perbarui timestamp aktivitas terakhir
$_SESSION['last_activity'] = time();

// ── Cek session login + hak akses ──────────────────────────────────────
require_once __DIR__ . '/../../backend/approval_access.php';

$access = $_SESSION['access'] ?? '';
if (empty($_SESSION['user_id']) || (!str_contains($access, 'WO_ID') && !is_admin_wo_access($access))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

// ── Lepas lock file session SEGERA setelah data session dibaca ──────────
// session_start() mengunci file session sampai request selesai. Karena
// halaman ini menembak beberapa fetch() sekaligus (get_filter_options,
// get_list/get_pivot, notification, dll) ke wo_api.php yang sama, request
// yang lebih berat akan menahan lock dan membuat request lain (termasuk
// notification) terlihat "Pending" lama di Network tab padahal query-nya
// sendiri cepat — mereka cuma antre menunggu lock dilepas.
// Kita sudah tidak menulis $_SESSION lagi setelah baris ini, jadi aman
// untuk menutup session di sini agar request paralel tidak saling blocking.
session_write_close();

// ── Koneksi DB ──────────────────────────────────────────────────────
// NOTE: sesuaikan path file koneksi ini jika berbeda dengan project Anda.
// File ini diasumsikan sama dengan yang dipakai oleh survey_b2s.php dan
// harus menghasilkan variabel $conn_mysql (mysqli connection).
require_once __DIR__ . '/../../backend/config.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_master_data':
        require __DIR__ . '/get_master_data.php';
        break;

    case 'check_node_id':
        require __DIR__ . '/check_node_id.php';
        break;

    case 'check_site_id':
        require __DIR__ . '/check_site_id.php';
        break;

    case 'submit':
        require __DIR__ . '/submit.php';
        break;

    case 'get_list':
        require __DIR__ . '/get_list.php';
        break;

    case 'get_pivot':
        require __DIR__ . '/get_pivot.php';
        break;

    case 'get_filter_options':
        // SEMENTARA: paksa PHP membuang cache OPcache untuk file ini
        if (function_exists('opcache_invalidate')) { @opcache_invalidate(__DIR__ . '/get_filter_options.php', true); }
        require __DIR__ . '/get_filter_options.php';
        break;

    case 'approve_reject':
        require __DIR__ . '/approve_reject.php';
        break;

    case 'assign_pmo':
        require __DIR__ . '/assign_pmo.php';
        break;

    case 'assign_costing':
        require __DIR__ . '/assign_costing.php';
        break;

    case 'get_wo_status_detail':
        require __DIR__ . '/get_wo_status_detail.php';
        break;

    case 'get_boq_candidates':
        require __DIR__ . '/get_boq_candidates.php';
        break;

    case 'submit_boq':
        require __DIR__ . '/submit_boq.php';
        break;

    case 'upload_hld':
        require __DIR__ . '/upload_hld.php';
        break;

    case 'upload_lld':
        require __DIR__ . '/upload_lld.php';
        break;

    case 'upload_completion':
        require __DIR__ . '/upload_completion.php';
        break;

    case 'get_vendors':
        require __DIR__ . '/get_vendors.php';
        break;

    case 'add_vendor':
        require __DIR__ . '/add_vendor.php';
        break;

    case 'assign_vendor':
        require __DIR__ . '/assign_vendor.php';
        break;

    case 'notification':
        require __DIR__ . '/notification.php';
        break;

    case 'ping':
        $_SESSION['last_activity'] = time();
        echo json_encode(['success' => true]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);
}
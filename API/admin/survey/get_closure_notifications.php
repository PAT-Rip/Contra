<?php
/**
 * API/admin/survey/get_closure_notifications.php  (GET)
 * Notifikasi lonceng, isinya berbeda per akses:
 *  - Admin(Closure)  : baris detail_closure yang menunggu approve/reject   (live, hilang bila sudah diproses)
 *  - PM (Closure)    : request rollback Add New + Edit Existing dari vendor (live, hilang bila sudah diproses)
 *  - Vendor (Closure): hasil approve/reject (Admin & PM) + rollback PM    (histori permanen + status dibaca)
 *
 * Output: { success, role, unread, items:[{key,kind,title,message,closure_id,tracing_id,at,is_read}] }
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

function out($code, $arr) { http_response_code($code); echo json_encode($arr); exit; }
set_exception_handler(function ($e) { out(500, ['success' => false, 'message' => $e->getMessage()]); });
set_error_handler(function ($no, $str, $file, $line) { out(500, ['success' => false, 'message' => "$str in $file line $line"]); });

session_start();
if (empty($_SESSION['user_id'])) out(403, ['success' => false, 'message' => 'Forbidden']);

require_once '../../../backend/config.php';
require_once '../../../backend/rollback_request_helper.php';

$access  = (string)($_SESSION['access'] ?? '');
$userId  = (string)$_SESSION['user_id'];
$items   = [];
$LIMIT   = 100;

function rows($conn, $sql, $types = '', $params = [])
{
    $st = mysqli_prepare($conn, $sql);
    if (!$st) throw new Exception('Prepare error: ' . mysqli_error($conn));
    if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$params);
    if (!mysqli_stmt_execute($st)) throw new Exception('Execute error: ' . mysqli_stmt_error($st));
    $res = mysqli_stmt_get_result($st);
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) $out[] = $r;
    mysqli_stmt_close($st);
    return $out;
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ Admin(Closure) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
if ($access === 'Admin(Closure)') {
    $r = rows($conn_mysql, "
        SELECT d.closure_id, d.tracing_id, s.cluster_name, s.vendor, s.survey_time
        FROM   detail_closure d
        JOIN   summary_closure s ON s.closure_id = d.closure_id
        WHERE  s.survey_status = '02. Waiting Approval'
          AND  (d.approval_status IS NULL OR d.approval_status = '')
        ORDER  BY s.survey_time DESC, d.tracing_id
        LIMIT  $LIMIT");
    foreach ($r as $x) {
        $items[] = [
            'key' => 'pending:' . $x['tracing_id'], 'kind' => 'approval_needed',
            'title' => 'Closure perlu di-approve',
            'message' => $x['tracing_id'] . ' Â· ' . $x['cluster_name'] . ' Â· ' . $x['vendor'],
            'closure_id' => $x['closure_id'], 'tracing_id' => $x['tracing_id'],
            'at' => $x['survey_time'], 'is_read' => false,
        ];
    }
    out(200, ['success' => true, 'role' => 'admin', 'unread' => count($items), 'items' => $items]);
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ PM (Closure) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
if ($access === 'PM (Closure)') {
    // Add New Closure
    $r = rows($conn_mysql, "
        SELECT closure_id, cluster_name, vendor, rollback_remark, rollback_date
        FROM   summary_closure
        WHERE  rollback_status IN ('waiting_approval','requested')
        ORDER  BY rollback_date DESC LIMIT $LIMIT");
    foreach ($r as $x) {
        $items[] = [
            'key' => 'add:' . $x['closure_id'], 'kind' => 'rollback_add',
            'title' => 'Request Add New Closure',
            'message' => $x['vendor'] . ' Â· ' . $x['cluster_name'],
            'closure_id' => $x['closure_id'], 'tracing_id' => '',
            'at' => $x['rollback_date'], 'is_read' => false,
        ];
    }
    // Edit Existing Closure (per baris)
    $r = rows($conn_mysql, "
        SELECT d.closure_id, d.tracing_id, d.lock_date, s.cluster_name, s.vendor
        FROM   detail_closure d
        JOIN   summary_closure s ON s.closure_id = d.closure_id
        WHERE  d.lock_status IN ('waiting_approval','requested')
        ORDER  BY d.lock_date DESC LIMIT $LIMIT");
    foreach ($r as $x) {
        $items[] = [
            'key' => 'edit:' . $x['tracing_id'], 'kind' => 'rollback_edit',
            'title' => 'Request Edit Existing Closure',
            'message' => $x['tracing_id'] . ' Â· ' . $x['vendor'] . ' Â· ' . $x['cluster_name'],
            'closure_id' => $x['closure_id'], 'tracing_id' => $x['tracing_id'],
            'at' => $x['lock_date'], 'is_read' => false,
        ];
    }
    usort($items, fn($a, $b) => strcmp((string)$b['at'], (string)$a['at']));
    out(200, ['success' => true, 'role' => 'pm', 'unread' => count($items), 'items' => $items]);
}

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ Vendor (Closure) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
if ($access === 'Vendor (Closure)') {
    $vendor = trim((string)($_SESSION['vendor'] ?? ''));
    if ($vendor === '') out(403, ['success' => false, 'message' => 'Vendor tidak ditemukan pada sesi login.']);

    // 1) Keputusan PM (rollback_history = histori permanen, tidak ikut tertimpa)
    $sum = rows($conn_mysql, "
        SELECT closure_id, cluster_name, rollback_history
        FROM   summary_closure
        WHERE  vendor = ? AND rollback_history IS NOT NULL AND rollback_history <> ''", 's', [$vendor]);
    foreach ($sum as $s) {
        foreach (rb_history_decode($s['rollback_history']) as $ev) {
            $type = $ev['type'] ?? ''; $act = $ev['action'] ?? '';
            $tid  = (string)($ev['tracing_id'] ?? '');
            if ($type === 'pm' && $act === 'rollback') {
                $title = 'Closure di-roll back oleh PM';
            } elseif (in_array($act, ['approved', 'rejected'], true)) {
                $what  = $type === 'edit' ? 'Request Edit Existing' : 'Request Add New';
                $title = $what . ($act === 'approved' ? ' disetujui' : ' ditolak');
            } else continue;
            $msg = $s['cluster_name'] . ($tid !== '' ? ' Â· ' . $tid : '');
            if ($act === 'rejected' && !empty($ev['reject_reason'])) $msg .= ' Â· Alasan: ' . $ev['reject_reason'];
            $items[] = [
                'key' => md5($s['closure_id'] . '|' . $type . '|' . $act . '|' . $tid . '|' . ($ev['at'] ?? '')),
                'kind' => $act === 'rejected' ? 'rejected' : 'approved',
                'title' => $title, 'message' => $msg,
                'closure_id' => $s['closure_id'], 'tracing_id' => $tid,
                'at' => $ev['at'] ?? '', 'is_read' => false,
            ];
        }
    }

    // 2) Approve / Reject baris oleh Admin (approval_status bersifat final â†’ histori aman)
    $det = rows($conn_mysql, "
        SELECT d.closure_id, d.tracing_id, d.approval_status, d.approval_remark, d.approval_date, s.cluster_name
        FROM   detail_closure d
        JOIN   summary_closure s ON s.closure_id = d.closure_id
        WHERE  s.vendor = ? AND d.approval_status IN ('Approved','Rejected')
        ORDER  BY d.approval_date DESC LIMIT $LIMIT", 's', [$vendor]);
    foreach ($det as $d) {
        $ok  = $d['approval_status'] === 'Approved';
        $msg = $d['tracing_id'] . ' Â· ' . $d['cluster_name'];
        if (!$ok && $d['reject_remark'] !== '') $msg .= ' Â· Alasan: ' . $d['reject_remark'];
        $items[] = [
            'key' => md5('appr|' . $d['tracing_id'] . '|' . $d['approval_date']),
            'kind' => $ok ? 'approved' : 'rejected',
            'title' => $ok ? 'Closure di-approve' : 'Closure di-reject',
            'message' => $msg, 'closure_id' => $d['closure_id'], 'tracing_id' => $d['tracing_id'],
            'at' => $d['approval_date'], 'is_read' => false,
        ];
    }

    usort($items, fn($a, $b) => strcmp((string)$b['at'], (string)$a['at']));
    $items = array_slice($items, 0, $LIMIT);

    // status dibaca (per user)
    $read = [];
    foreach (rows($conn_mysql, "SELECT event_key FROM closure_notif_read WHERE user_id = ?", 's', [$userId]) as $r) {
        $read[$r['event_key']] = true;
    }
    $unread = 0;
    foreach ($items as &$it) {
        $it['is_read'] = isset($read[$it['key']]);
        if (!$it['is_read']) $unread++;
    }
    unset($it);
    out(200, ['success' => true, 'role' => 'vendor', 'unread' => $unread, 'items' => $items]);
}

out(403, ['success' => false, 'message' => 'Forbidden']);


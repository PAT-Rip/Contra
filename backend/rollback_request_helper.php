<?php

/**
 * backend/rollback_request_helper.php
 *
 * Konstanta & helper kecil untuk request roll back Vendor (Closure).
 *
 * ADD NEW CLOSURE  → disimpan di summary_closure:
 *     rollback_status : 'waiting_approval' → 'approved' | 'rejected'
 *     rollback_remark : remark vendor (+ pemisah + alasan reject PM bila ditolak)
 *     rollback_date   : waktu request / waktu keputusan
 *
 * EDIT EXISTING CLOSURE → disimpan di detail_closure (per baris / tracing_id):
 *     lock_status : 'waiting_approval' → 'unlock' (approve) | 'rejected' (reject)
 *     lock_remark : remark vendor (+ pemisah + alasan reject PM bila ditolak)
 *     lock_date   : waktu request / waktu keputusan
 *   (summary_closure.rollback_* TIDAK diubah untuk Edit Existing Closure)
 *
 * RIWAYAT ROLL BACK → summary_closure.rollback_history (JSON array, kronologis):
 *     [{ type: 'add'|'edit'|'pm', action: 'approved'|'rejected'|'rollback',
 *        at: 'Y-m-d H:i:s', by: '<username PM>', tracing_id?: '...',
 *        remark: '<remark vendor/reason>', reject_reason?: '<alasan reject>' }, ...]
 *   Dipakai untuk histori permanen Add New, Edit Existing, dan roll back langsung PM.
 */

if (!defined('RB_STATUS_WAITING')) {
    define('RB_STATUS_WAITING', 'waiting_approval');
    define('RB_STATUS_APPROVED', 'approved');
    define('RB_STATUS_REJECTED', 'rejected');
    // Pemisah saat alasan reject PM digabung (concat) ke remark vendor
    define('RB_REMARK_SEPARATOR', ' | Reject PM: ');
}

if (!function_exists('rb_is_pending_status')) {
    function rb_is_pending_status($status): bool
    {
        return strtolower(trim((string)$status)) === RB_STATUS_WAITING;
    }
}

if (!function_exists('rb_concat_remark')) {
    /** "<remark vendor> | Reject PM: <alasan>" */
    function rb_concat_remark(string $base, string $reason): string
    {
        $base   = trim($base);
        $reason = trim($reason);
        return $base === '' ? ('Reject PM: ' . $reason) : ($base . RB_REMARK_SEPARATOR . $reason);
    }
}

if (!defined('RB_HISTORY_MAX')) {
    // Batasi jumlah event agar kolom tidak tumbuh tanpa batas.
    define('RB_HISTORY_MAX', 100);
    // Batas aman ukuran JSON (byte) agar tetap muat di kolom TEXT sekalipun.
    define('RB_HISTORY_MAX_BYTES', 60000);
}

if (!function_exists('rb_history_has_column')) {
    /** Apakah summary_closure.rollback_history sudah tersedia? */
    function rb_history_has_column($conn): bool
    {
        static $has = null;
        if ($has !== null) return $has;
        $res = mysqli_query($conn, "SHOW COLUMNS FROM summary_closure LIKE 'rollback_history'");
        $has = $res && mysqli_num_rows($res) > 0;
        if ($res) mysqli_free_result($res);
        return $has;
    }
}

if (!function_exists('rb_history_decode')) {
    /**
     * Normalisasi nilai kolom rollback_history menjadi array event.
     * Menerima JSON string, array (jika driver sudah decode), atau NULL/''.
     */
    function rb_history_decode($raw): array
    {
        if (is_array($raw)) return array_values($raw);
        $raw = trim((string)$raw);
        if ($raw === '') return [];
        $arr = json_decode($raw, true);
        return is_array($arr) ? array_values($arr) : [];
    }
}

if (!function_exists('rb_history_append')) {
    /** Tambah 1 event ke array histori (dipotong ke RB_HISTORY_MAX event terakhir). */
    function rb_history_append(array $history, array $event): array
    {
        $history[] = $event;
        if (count($history) > RB_HISTORY_MAX) {
            $history = array_slice($history, -RB_HISTORY_MAX);
        }
        return array_values($history);
    }
}

if (!function_exists('rb_history_store')) {
    /**
     * Append satu event ke summary_closure.rollback_history.
     * Harus dipanggil di dalam transaksi yang sama dengan perubahan status roll back.
     * Return array histori terbaru, atau null bila kolom belum ada.
     */
    function rb_history_store($conn, string $closure_id, array $event): ?array
    {
        if (!rb_history_has_column($conn)) return null;

        $st = mysqli_prepare($conn, "SELECT rollback_history FROM summary_closure WHERE closure_id = ? LIMIT 1");
        if (!$st) throw new Exception('Prepare history error: ' . mysqli_error($conn));
        mysqli_stmt_bind_param($st, 's', $closure_id);
        if (!mysqli_stmt_execute($st)) throw new Exception('Ambil history error: ' . mysqli_stmt_error($st));
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        mysqli_stmt_close($st);
        if (!$row) return null;

        $history = rb_history_append(rb_history_decode($row['rollback_history'] ?? ''), $event);
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) $flags |= JSON_INVALID_UTF8_SUBSTITUTE;

        // Encode + buang event paling lama bila melebihi batas ukuran kolom.
        while (true) {
            $json = json_encode($history, $flags);
            if ($json === false) {
                throw new Exception('Gagal encode rollback_history: ' . json_last_error_msg());
            }
            if (strlen($json) <= RB_HISTORY_MAX_BYTES || count($history) <= 1) break;
            array_shift($history);
        }

        $st = mysqli_prepare($conn, "UPDATE summary_closure SET rollback_history = ? WHERE closure_id = ?");
        if (!$st) throw new Exception('Prepare update history error: ' . mysqli_error($conn));
        mysqli_stmt_bind_param($st, 'ss', $json, $closure_id);
        if (!mysqli_stmt_execute($st)) throw new Exception('Update history error: ' . mysqli_stmt_error($st));
        mysqli_stmt_close($st);

        return $history;
    }
}
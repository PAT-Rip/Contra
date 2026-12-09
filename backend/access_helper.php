<?php
// ══════════════════════════════════════════════════════════════════
//  backend/access_helper.php — Normalisasi label access user
//
//  Tujuan:
//  Nilai access di contra_user kadang ditulis dengan gaya berbeda
//  (mis. "Admin (Closure)" dengan spasi, "admin(closure)" huruf kecil,
//  atau ada spasi/karakter tak terlihat di ujung). Perbedaan ini membuat
//  user gagal login / ditolak halaman karena semua gate memakai
//  perbandingan string persis.
//
//  normalize_access_label() mengembalikan label baku yang dipakai kode
//  (mis. "Admin(Closure)"), atau string asli yang sudah dirapikan kalau
//  tidak dikenali. Hanya perbedaan spasi & kapitalisasi yang disamakan;
//  nilai yang benar-benar berbeda TIDAK dipetakan diam-diam.
// ══════════════════════════════════════════════════════════════════

if (!function_exists('canonical_access_list')) {
    /**
     * Daftar label access baku yang dikenal aplikasi.
     * Dipakai untuk mengembalikan kapitalisasi & spasi yang benar.
     */
    function canonical_access_list(): array
    {
        return [
            'Super Admin',
            'Admin',
            'Admin(Closure)',
            'PM (Closure)',
            'Vendor (Closure)',
            'Admin (CQT)',
            'admin(WO)',
            'Admin (OLT)',
            'Admin (NR)',
            'admin(LLD)',
            'admin(HLD)',
            'WO_view',
            'admin(PMO)',
            'admin(Costing)',
            'BAUT (B2S)',
            'BAUT (RBL)',
            'FIBER (B2S)',
            'FIBER (RBL)',
            'Monitor (B2S)',
            'Monitor (RBL)',
            'Survey (B2S)',
            'Survey (RBL)',
            'Survey (CQT)',
            'Survey (Both)',
            'survey (Closure)',
            'WO_ID',
            'fiber',
            'BII',
        ];
    }
}

if (!function_exists('access_key')) {
    /**
     * Kunci pembanding: buang karakter tak terlihat + semua spasi,
     * lalu lowercase. "Admin (Closure)" dan "Admin(Closure)" -> "admin(closure)".
     */
    function access_key($raw): string
    {
        $raw = (string) $raw;
        // zero-width space/joiner, word joiner, BOM
        $cleaned = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $raw);
        if ($cleaned !== null) {
            $raw = $cleaned;
        }
        // semua jenis spasi (termasuk NBSP) dibuang
        $cleaned = preg_replace('/[\s\x{00A0}]+/u', '', $raw);
        if ($cleaned !== null) {
            $raw = $cleaned;
        }
        return strtolower($raw);
    }
}

if (!function_exists('normalize_access_label')) {
    /**
     * Kembalikan label access baku untuk $raw.
     * - Perbedaan spasi/kapitalisasi/karakter tak terlihat -> label baku.
     * - "Admin" adalah role tersendiri (view-only), bukan alias Super Admin.
     * - Tidak dikenali -> string asli yang spasinya sudah dirapikan.
     */
    function normalize_access_label($raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        $key = access_key($raw);
        foreach (canonical_access_list() as $canonical) {
            if (access_key($canonical) === $key) {
                return $canonical;
            }
        }

        return preg_replace('/\s+/', ' ', $raw) ?? $raw;
    }
}

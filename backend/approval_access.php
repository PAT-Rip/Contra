<?php
// ══════════════════════════════════════════════════════════════════
//  backend/approval_access.php — Hak akses Approval Work Order
//
//  Satu sumber kebenaran untuk:
//   1. Daftar access yang boleh membuka halaman admin_wo.
//   2. Daftar access yang boleh menekan Approve / Reject.
//   3. Pemetaan access -> project_type yang boleh di-approve.
//
//  Nilai project_type yang dipakai di sini adalah LABEL yang tersimpan
//  di contra_create_wo.project_type (lihat pages/wo/project_type_modal.php),
//  bukan kode A/B/C. Project type kosong (WO lama / baris master_nosa)
//  dibaca sebagai "Relocation & Dismantle", mengikuti logika status yang
//  sudah dipakai di wo_approval.php / wo_status.php.
// ══════════════════════════════════════════════════════════════════

require_once __DIR__ . '/access_helper.php';

if (!function_exists('admin_wo_access_list')) {
    /** Semua access yang diizinkan membuka halaman admin_wo. */
    function admin_wo_access_list(): array
    {
        return [
            'admin(WO)',
            'Admin (OLT)',
            'Admin (NR)',
            'admin(LLD)',
            'admin(HLD)',
            'WO_view',
            'admin(PMO)',
            'admin(Costing)',
            'Super Admin',
        ];
    }
}

if (!function_exists('is_admin_wo_access')) {
    /** Cek access dengan toleransi spasi/kapitalisasi (via access_key). */
    function is_admin_wo_access($access): bool
    {
        $key = access_key($access);
        foreach (admin_wo_access_list() as $role) {
            if (access_key($role) === $key) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('approval_project_type_map')) {
    /**
     * Role approval -> project_type yang boleh disetujui.
     * Gunakan label persis seperti di DB.
     */
    function approval_project_type_map(): array
    {
        // Semua approval untuk WO berstatus "Waiting for Approval" hanya
        // ditangani oleh admin(PMO) dan Super Admin (semua project_type).
        // Role lain tetap bisa membuka halaman wo_approval, tetapi tidak
        // memiliki hak Approve / Reject.
        $all_types = ['Relocation & Dismantle', 'Network Resiliency', 'OLT & AGG'];

        return [
            'admin(WO)'   => [],
            'Admin (OLT)' => [],
            'Admin (NR)'  => [],
            'admin(LLD)'  => [],
            'admin(HLD)'  => [],
            'admin(PMO)'  => $all_types,
            'Super Admin' => $all_types,
        ];
    }
}

if (!function_exists('approval_project_types')) {
    /** Daftar project_type yang boleh di-approve oleh $access (kosong = tidak bisa approve). */
    function approval_project_types($access): array
    {
        $key = access_key($access);
        foreach (approval_project_type_map() as $role => $types) {
            if (access_key($role) === $key) {
                return $types;
            }
        }
        return [];
    }
}

if (!function_exists('is_approval_access')) {
    /** Apakah $access termasuk role yang boleh approve/reject WO? */
    function is_approval_access($access): bool
    {
        return approval_project_types($access) !== [];
    }
}

if (!function_exists('is_hld_access')) {
    /** admin(HLD) — role yang meng-upload KMZ & TRF pada tahap On Process HLD. */
    function is_hld_access($access): bool
    {
        return access_key($access) === access_key('admin(HLD)');
    }
}

if (!function_exists('is_lld_access')) {
    /** admin(LLD) — role tahap lanjutan setelah HLD selesai. */
    function is_lld_access($access): bool
    {
        return access_key($access) === access_key('admin(LLD)');
    }
}

if (!function_exists('is_vendor_assign_access')) {
    /** admin(PMO) & Super Admin — yang boleh Assign Vendor & menambah vendor baru. */
    function is_vendor_assign_access($access): bool
    {
        $key = access_key($access);
        return $key === access_key('admin(PMO)') || $key === access_key('Super Admin');
    }
}

if (!function_exists('normalize_project_type_for_access')) {
    /** Project type kosong dari DB dianggap "Relocation & Dismantle". */
    function normalize_project_type_for_access($projectType): string
    {
        $pt = trim((string) $projectType);
        return $pt === '' ? 'Relocation & Dismantle' : $pt;
    }
}

if (!function_exists('master_nosa_project_type')) {
    /**
     * Project type untuk semua baris virtual yang sumber datanya master_nosa
     * (wo_id yang belum dibuat di contra_create_wo). Dipakai get_list.php
     * dan get_pivot.php supaya filter project_type memasukkan baris tersebut.
     */
    function master_nosa_project_type(): string
    {
        return 'Relocation & Dismantle';
    }
}

if (!function_exists('can_approve_project_type')) {
    /** Cek apakah $access boleh meng-approve baris dengan project_type tertentu. */
    function can_approve_project_type($access, $projectType): bool
    {
        $types = approval_project_types($access);
        if ($types === []) {
            return false;
        }
        return in_array(normalize_project_type_for_access($projectType), $types, true);
    }
}

if (!function_exists('approval_project_type_sql')) {
    /**
     * Fragmen SQL + parameter untuk memfilter baris yang boleh di-approve.
     * Dipakai notification.php agar badge mengikuti project_type role.
     *
     * @return array{0: string, 1: array}
     */
    function approval_project_type_sql($access, string $column = 'project_type'): array
    {
        $types  = approval_project_types($access);
        $params = [];
        if ($types === []) {
            return ['1 = 0', $params];
        }

        $parts = [];
        foreach ($types as $type) {
            if ($type === 'Relocation & Dismantle') {
                // WO lama / baris master_nosa punya project_type NULL atau ''.
                $parts[]  = "($column = ? OR $column IS NULL OR $column = '')";
                $params[] = $type;
            } else {
                $parts[]  = "$column = ?";
                $params[] = $type;
            }
        }
        return ['(' . implode(' OR ', $parts) . ')', $params];
    }
}
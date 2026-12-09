<?php
// ──────────────────────────────────────────────────────────────────────
//  vendor_list.php — Daftar vendor (alias : nama) untuk Assign Vendor.
//
//  1. Vendor bawaan ditulis langsung di kode (wo_vendor_defaults()).
//  2. Vendor yang ditambah lewat tombol "Add New Vendor" disimpan server di
//     backend/wo_vendor_custom.json, lalu digabung ke dropdown. File PHP
//     sengaja TIDAK ditulis ulang saat runtime (rawan merusak / injeksi kode).
//     Untuk menjadikan vendor baru "permanen di kode", pindahkan barisnya
//     dari JSON ke wo_vendor_defaults().
// ──────────────────────────────────────────────────────────────────────

if (!function_exists('wo_vendor_defaults')) {
    /** @return array<string,string> alias => nama vendor */
    function wo_vendor_defaults(): array
    {
        return [
            'AKT'      => 'PT ANDIKA KOMUNIKA TAMA',
            'ATP'      => 'PT ANUGERAH TERANG PERSADA',
            'BLS'      => 'PT BARUCH LEBARACH SEJAHTERA',
            'BMG'      => 'PT BACH MULTI GLOBAL',
            'BMLM'     => 'PT BINTANG MARAGA LINTAS MEDIA',
            'CKT'      => 'PT CIPTA KARYA TECHNOLOGY',
            'CORNING'  => 'PT GARUDA BAKTI SEJAHTERA (GBS)',
            'D-LINK'   => 'PT D-LINK SYSTEM INDONESIA',
            'FTI'      => 'PT FIBERHOME TECHNOLOGIES INDONESIA',
            'HUAWEI'   => 'PT HUAWEI TECH INVESTMENT',
            'ISOL'     => 'PT INFRA SOLUSI INDONESIA',
            'JAVAN'    => 'PT JAVAN CIPTA SOLUSI',
            'JIP'      => 'PT JAYA INDO PRATAMA',
            'KESA'     => 'PT KHARISMA ELSYADAI SUKSES ABADI',
            'KUBAYAN'  => 'PT KUBAYAN LESTARI JAYA',
            'LKT'      => 'PT LANGGENG KARYA TEKNIK',
            'LN'       => 'PT LINKNET TBK',
            'LNB'      => 'PT LINKNET-BMG',
            'MANDAU'   => 'PT MANDIRI DAYA UTAMA',
            'MIS'      => 'PT MORASHA INTI SHABIRA',
            'MKN'      => 'PT MULTI KONTROL NUSANTARA',
            'MPS'      => 'PT MERBAU PRIMA SAKTI',
            'NEORA'    => 'PT NEORA INFRASTRUCTURE INDONESIA',
            'NJS'      => 'PT NISCALA JARINGAN SOLUSI',
            'QUANTUM'  => 'PT QUANTUM NUSATAMA',
            'RJGF'     => 'PT RJGF INTERNATIONAL INDONESIA',
            'RPA'      => 'PT RONA PERSADA ANGKASA',
            'RPS'      => 'PT RIZKI PRIMA SAKTI',
            'SKA'      => 'PT SELARAS KAYU ABADI',
            'SMT'      => 'PT SOLUSI MITRA TAMA',
            'SOBAT'    => 'PT SOBAT BANGUN TELCO',
            'SVM'      => 'PT SATU VISI MEDIA',
            'TMT'      => 'PT TRIJAYA MAJU TOTALINDO',
            'TPN'      => 'PT TRITUNAS PUTRA NUSANTARA',
            'VIP'      => 'PT VIRGO INTIGRAHA PRATAMA',
            'YOFC'     => 'PT YOFC INTERNATIONAL INDONESIA',
            'ZTE'      => 'PT ZTE INDONESIA',
        ];
    }
}

if (!function_exists('wo_vendor_custom_file')) {
    /** Lokasi file vendor tambahan (pastikan folder ini bisa ditulis oleh PHP). */
    function wo_vendor_custom_file(): string
    {
        return __DIR__ . '/../../backend/wo_vendor_custom.json';
    }
}

if (!function_exists('wo_vendor_custom')) {
    /** @return array<string,string> alias => nama vendor tambahan */
    function wo_vendor_custom(): array
    {
        $file = wo_vendor_custom_file();
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($file), true);
        $out  = [];
        if (is_array($data)) {
            foreach ($data as $alias => $name) {
                if (is_string($alias) && is_string($name) && $alias !== '' && $name !== '') {
                    $out[$alias] = $name;
                }
            }
        }
        return $out;
    }
}

if (!function_exists('wo_vendor_all')) {
    /** Gabungan bawaan + tambahan, urut alias. @return array<int,array{alias:string,name:string,custom:bool}> */
    function wo_vendor_all(): array
    {
        $rows = [];
        foreach (wo_vendor_defaults() as $a => $n) {
            $rows[$a] = ['alias' => $a, 'name' => $n, 'custom' => false];
        }
        foreach (wo_vendor_custom() as $a => $n) {
            if (!isset($rows[$a])) {
                $rows[$a] = ['alias' => $a, 'name' => $n, 'custom' => true];
            }
        }
        uksort($rows, 'strnatcasecmp');
        return array_values($rows);
    }
}

if (!function_exists('wo_vendor_find')) {
    /** Cari vendor berdasarkan alias (case-insensitive). */
    function wo_vendor_find(string $alias): ?array
    {
        $alias = strtoupper(trim($alias));
        foreach (wo_vendor_all() as $v) {
            if (strtoupper($v['alias']) === $alias) {
                return $v;
            }
        }
        return null;
    }
}

if (!function_exists('wo_vendor_add')) {
    /** @return array{0:bool,1:string,2:?array} [ok, pesan, vendor] */
    function wo_vendor_add(string $alias, string $name): array
    {
        $alias = strtoupper(trim(preg_replace('/\s+/', ' ', $alias)));
        $name  = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $name)), 'UTF-8');

        if (!preg_match('/^[A-Z0-9][A-Z0-9 &._\-]{0,29}$/', $alias)) {
            return [false, 'Alias must be 1-30 characters (letters, numbers, space, & . _ -).', null];
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9 &.,()\/\'\-]{2,99}$/', $name)) {
            return [false, 'Vendor name must be 3-100 characters (letters, numbers, space and & . , ( ) / \' -).', null];
        }
        if (in_array($alias, ['NY', 'NY ASSIGN', 'NO NEED', 'NULL', '0', '-'], true)) {
            return [false, 'This alias is reserved.', null];
        }

        $file = wo_vendor_custom_file();
        $fh   = @fopen($file, 'c+');
        if (!$fh) {
            error_log('[vendor_list] cannot open ' . $file);
            return [false, 'Cannot save the vendor list (file not writable). Contact admin.', null];
        }
        flock($fh, LOCK_EX);
        try {
            // Baca ulang di dalam lock supaya dua penambahan bersamaan tidak saling menimpa.
            $custom = json_decode((string) stream_get_contents($fh), true);
            if (!is_array($custom)) {
                $custom = [];
            }
            foreach (array_merge(wo_vendor_defaults(), $custom) as $a => $n) {
                if (strtoupper((string) $a) === $alias) {
                    return [false, 'Alias "' . $alias . '" already exists.', null];
                }
                if (mb_strtoupper((string) $n, 'UTF-8') === $name) {
                    return [false, 'Vendor name already exists (alias "' . $a . '").', null];
                }
            }
            $custom[$alias] = $name;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($custom, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($fh);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
        return [true, 'Vendor added.', ['alias' => $alias, 'name' => $name, 'custom' => true]];
    }
}

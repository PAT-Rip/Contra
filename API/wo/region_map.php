<?php
// ──────────────────────────────────────────────────────────────────────
//  Shared mapping hardcoded City → Region.
//  Dipakai oleh get_list.php, get_pivot.php (Region di tabel), dan
//  get_filter_options.php (opsi filter Region). Sama seperti
//  CITY_REGION_MAP di wo_page.php.
// ──────────────────────────────────────────────────────────────────────

$REGION_CITY_MAP = [
    'BALI' => 'JAWA TIMUR',
    'BANDUNG' => 'JAWA BARAT',
    'BANDUNG BARAT' => 'JAWA BARAT',
    'BANDUNG SELATAN' => 'JAWA BARAT',
    'BANTUL' => 'JATENG SELATAN',
    'BANYUMAS' => 'JATENG SELATAN',
    'BATAM' => 'SUMATERA',
    'BATU' => 'JAWA TIMUR',
    'BEKASI' => 'JABO',
    'BINTARO' => 'JABO',
    'BOGOR' => 'JABO',
    'BOJONEGORO' => 'JAWA TIMUR',
    'BOYOLALI' => 'JATENG SELATAN',
    'BREBES' => 'JATENG UTARA',
    'CIAMIS' => 'JAWA BARAT',
    'CIANJUR' => 'JAWA BARAT',
    'CIBUBUR' => 'JABO',
    'CIKAMPEK' => 'JAWA BARAT',
    'CILACAP' => 'JATENG SELATAN',
    'CILEGON' => 'JABO',
    'CIMAHI' => 'JAWA BARAT',
    'CINERE' => 'JABO',
    'CIPADUNG' => 'JAWA BARAT',
    'CIREBON' => 'JAWA BARAT',
    'DELI SERDANG' => 'SUMATERA',
    'DEMAK' => 'JATENG UTARA',
    'DEPOK' => 'JABO',
    'GARUT' => 'JAWA BARAT',
    'GRESIK' => 'JAWA TIMUR',
    'INDRAMAYU' => 'JAWA BARAT',
    'JAKARTA' => 'JABO',
    'JAKARTA BARAT' => 'JABO',
    'JAKARTA PUSAT' => 'JABO',
    'JAKARTA SELATAN' => 'JABO',
    'JAKARTA TIMUR' => 'JABO',
    'JAKARTA UTARA' => 'JABO',
    'JEMBER' => 'JAWA TIMUR',
    'JONGGOL' => 'JABO',
    'KARAWANG' => 'JABO',
    'KEDIRI' => 'JAWA TIMUR',
    'KIARACONDONG' => 'JAWA BARAT',
    'KUNINGAN' => 'JAWA BARAT',
    'MADIUN' => 'JAWA TIMUR',
    'MAGELANG' => 'JATENG SELATAN',
    'MALANG' => 'JAWA TIMUR',
    'MEDAN' => 'SUMATERA',
    'MOJOKERTO' => 'JAWA TIMUR',
    'PALEMBANG' => 'SUMATERA',
    'PASURUAN' => 'JAWA TIMUR',
    'PATI' => 'JATENG UTARA',
    'PEKALONGAN' => 'JATENG UTARA',
    'PEMALANG' => 'JATENG UTARA',
    'PEMATANG SIANTAR' => 'SUMATERA',
    'PONOROGO' => 'JAWA TIMUR',
    'PROBOLINGGO' => 'JAWA TIMUR',
    'PURBALINGGA' => 'JATENG SELATAN',
    'PURWAKARTA' => 'JAWA BARAT',
    'PURWOKERTO' => 'JATENG SELATAN',
    'SALATIGA' => 'JATENG UTARA',
    'SEMARANG' => 'JATENG UTARA',
    'SERANG' => 'JABO',
    'SIDOARJO' => 'JAWA TIMUR',
    'SIMALUNGUN' => 'SUMATERA',
    'SLEMAN' => 'JATENG SELATAN',
    'SOLO' => 'JATENG SELATAN',
    'SUBANG' => 'JAWA BARAT',
    'SUKABUMI' => 'JAWA BARAT',
    'SUKOHARJO' => 'JATENG SELATAN',
    'SUMEDANG' => 'JAWA BARAT',
    'SURABAYA' => 'JAWA TIMUR',
    'SURAKARTA' => 'JATENG SELATAN',
    'TANGERANG' => 'JABO',
    'TANGERANG SELATAN' => 'JABO',
    'TASIKMALAYA' => 'JAWA BARAT',
    'TEGAL' => 'JATENG UTARA',
    'TULUNGAGUNG' => 'JAWA TIMUR',
    'YOGYAKARTA' => 'JATENG SELATAN',    
];

// Bangun SQL CASE expression untuk menurunkan Region dari City:
// mapping diprioritaskan, fallback ke $fallbackExpr bila city tidak ada
// di mapping.
function regionValueExpr($cityExpr, $fallbackExpr) {
    global $REGION_CITY_MAP;
    $case = 'CASE UPPER(TRIM(' . $cityExpr . '))';
    foreach ($REGION_CITY_MAP as $c => $r) {
        $case .= " WHEN '" . $c . "' THEN '" . $r . "'";
    }
    $case .= ' ELSE ' . $fallbackExpr . ' END';
    // Samakan format semua nilai region: trim + uppercase. Mapping City→Region
    // memang sudah uppercase, tetapi fallback dari kolom region bisa berbeda
    // kapitalisasi (mis. "Jawa Timur"). Normalisasi di sini membuat nilai yang
    // sebenarnya sama selalu menghasilkan string yang identik, sehingga pivot
    // tidak memecahnya menjadi beberapa kolom.
    return 'UPPER(TRIM(' . $case . '))';
}
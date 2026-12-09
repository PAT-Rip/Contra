<?php
/**
 * Migrasi idempotent untuk fitur upload HLD:
 *  - menambah kolom file_kmz_hld & file_trf di contra_create_wo
 *  - mengisi general_status = 'On Process HLD' untuk baris Approved lama
 *    yang general_status-nya masih kosong
 *
 * Aman dijalankan berulang kali.
 */
require_once __DIR__ . '/config.php';

function column_exists($conn, string $column): bool
{
    $stmt = mysqli_prepare($conn, "SHOW COLUMNS FROM contra_create_wo LIKE ?");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 's', $column);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $exists = mysqli_num_rows($res) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}

$added = [];
if (!column_exists($conn_mysql, 'file_kmz_hld')) {
    mysqli_query($conn_mysql,
        "ALTER TABLE contra_create_wo ADD COLUMN file_kmz_hld varchar(255) NULL AFTER file_kmz"
    ) or die('ALTER file_kmz_hld failed: ' . mysqli_error($conn_mysql) . PHP_EOL);
    $added[] = 'file_kmz_hld';
}
if (!column_exists($conn_mysql, 'file_trf')) {
    mysqli_query($conn_mysql,
        "ALTER TABLE contra_create_wo ADD COLUMN file_trf varchar(255) NULL AFTER file_kmz_hld"
    ) or die('ALTER file_trf failed: ' . mysqli_error($conn_mysql) . PHP_EOL);
    $added[] = 'file_trf';
}

$res = mysqli_query($conn_mysql,
    "UPDATE contra_create_wo
     SET general_status = 'On Process HLD'
     WHERE status_approval = 'Approved'
       AND (general_status IS NULL OR TRIM(general_status) = '')"
);
if (!$res) {
    die('Backfill general_status failed: ' . mysqli_error($conn_mysql) . PHP_EOL);
}
$backfilled = mysqli_affected_rows($conn_mysql);

echo 'columns_added=' . ($added ? implode(',', $added) : 'none') . PHP_EOL;
echo 'rows_backfilled=' . $backfilled . PHP_EOL;

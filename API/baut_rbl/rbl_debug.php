<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (RBL)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session invalid']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$vendor = $_SESSION['vendor'];

// Check total records for vendor
$total = mysqli_fetch_assoc(mysqli_query($conn_mysql, 
    "SELECT COUNT(*) as cnt FROM rbl_bast WHERE contractor_lm = '$vendor' OR contractor_feeder = '$vendor'"
));

// Check records with status
$status = mysqli_fetch_assoc(mysqli_query($conn_mysql,
    "SELECT COUNT(*) as cnt FROM rbl_bast 
     WHERE (contractor_lm = '$vendor' OR contractor_feeder = '$vendor')
     AND (status_doc_atp_lm = '05. NY Request ATP (SAP Completed)' OR status_doc_atp_fd = '05. NY Request ATP (SAP Completed)')"
));

// Get sample data
$sample = mysqli_query($conn_mysql, 
    "SELECT cluster_id, fdt_id, pid_lm, pid_feeder, contractor_lm, contractor_feeder, status_doc_atp_lm, status_doc_atp_fd 
     FROM rbl_bast 
     WHERE contractor_lm = '$vendor' OR contractor_feeder = '$vendor'
     LIMIT 5"
);

$samples = [];
while ($row = mysqli_fetch_assoc($sample)) {
    $samples[] = $row;
}

echo json_encode([
    'success' => true,
    'vendor' => $vendor,
    'total_records' => $total['cnt'],
    'records_with_status' => $status['cnt'],
    'sample_data' => $samples
]);

mysqli_close($conn_mysql);
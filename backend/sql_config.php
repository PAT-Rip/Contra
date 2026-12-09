<?php

$conn_sqlsrv = null;

if (function_exists('sqlsrv_connect')) {
    $serverName = "202.67.10.162,25000";
    $connectionOptions = array(
        "Database" => "master_nro",
        "UID" => "cp_nro",
        "PWD" => "SoLID12!@"
    );
    $conn_sqlsrv = sqlsrv_connect($serverName, $connectionOptions);
    if (!$conn_sqlsrv) {
        error_log('[sql_config] sqlsrv_connect failed: ' . print_r(sqlsrv_errors(), true));
        $conn_sqlsrv = null;
    }
}

define('BASE_URL', '/devsite');


<?php
session_start();
header('Content-Type: application/json');
echo json_encode([
  'user_id'  => $_SESSION['user_id']  ?? 'KOSONG',
  'access'   => $_SESSION['access']   ?? 'KOSONG',
  'vendor'   => $_SESSION['vendor']   ?? 'KOSONG',
  'username' => $_SESSION['username'] ?? 'KOSONG',
]);
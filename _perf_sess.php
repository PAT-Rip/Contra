<?php
session_start();
$_SESSION['user_id'] = 'perf-test';
$_SESSION['access']  = 'admin(WO)';
echo session_id();
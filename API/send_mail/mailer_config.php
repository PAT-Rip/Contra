<?php

return [
    // ── SMTP Gmail ─────────────────────────────────────────────
    'smtp_host'       => 'smtp.gmail.com',
    'smtp_port'       => 587,
    'smtp_secure'     => 'tls',
    'smtp_username'   => 'rifatsyauqi88@gmail.com',        // Ganti dengan Gmail pengirim
    'smtp_password'   => 'wjti yayu nmjt qiea',      // Gunakan App Password Gmail
    'from_email'      => 'rifatsyauqi88@gmail.com',
    'from_name'       => 'Work Order System',

    // ── Penerima Tetap (To) ───────────────────────────────────
    // Email tujuan utama — bisa campur Gmail, Office, dll.
    'to_addresses'    => [
        'rifatsyq2@gmail.com',
        'rifat.syauqi@bach-project.com'
        
    ],

    // ── Tembusan (CC) ─────────────────────────────────────────
    // Email CC — bisa campur Gmail, Office, dll.
    'cc_addresses'    => [
        'robiah.adawiyah@bach-project.com'
        // Tambah sesuai kebutuhan
    ],
];

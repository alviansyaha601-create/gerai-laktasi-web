<?php
// Salin file ini menjadi config.php lalu isi sesuai komputer masing-masing.
// JANGAN commit config.php (berisi password).
return [
    'host'   => 'localhost',
    'port'   => '5432',
    'dbname' => 'gerai_laktasi',
    'user'   => 'postgres',
    'pass'   => 'ISI_PASSWORD',
    // Akun admin untuk masuk ke web (boleh diganti sendiri)
    'admin_user' => 'admin',
    'admin_pass' => 'admin123',
];
<?php
// Koneksi PostgreSQL (PDO + prepared statement). Pakai: require __DIR__.'/../config/db.php'; -> variabel $pdo
$cfgFile = __DIR__ . '/config.php';
if (!file_exists($cfgFile)) {
    die('config/config.php belum ada. Salin config/config.example.php menjadi config/config.php lalu isi password.');
}
$cfg = require $cfgFile;
require_once __DIR__ . '/../includes/auth.php';
require_login(); // semua halaman wajib login admin
try {
    $pdo = new PDO(
        "pgsql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['dbname']}",
        $cfg['user'], $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
}
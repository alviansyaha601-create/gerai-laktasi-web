<?php
// Login admin sederhana berbasis session.
// Kredensial dibaca dari config/config.php (kunci 'admin_user' dan 'admin_pass');
// bila tidak ada, dipakai bawaan admin / admin123. 'admin_pass' boleh teks biasa atau hash password_hash().
if (session_status() === PHP_SESSION_NONE) session_start();

// URL dasar aplikasi (mis. /GeraiLaktasi), dihitung dari lokasi folder proyek terhadap document root.
function app_url(): string {
    $root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($doc !== '' && stripos($root, $doc) === 0) return rtrim(substr($root, strlen($doc)), '/');
    return '';
}

function login_benar(array $cfg, string $user, string $pass): bool {
    $u = $cfg['admin_user'] ?? 'admin';
    $p = $cfg['admin_pass'] ?? 'admin123';
    $passOk = (strpos($p, '$2y$') === 0) ? password_verify($pass, $p) : hash_equals((string)$p, $pass);
    return hash_equals((string)$u, $user) && $passOk;
}

function sudah_login(): bool { return !empty($_SESSION['admin']); }

// Dipanggil otomatis dari config/db.php: semua halaman (dan aksi hapus/ubah) wajib login.
function require_login(): void {
    if (!sudah_login()) { header('Location: ' . app_url() . '/login.php'); exit; }
}
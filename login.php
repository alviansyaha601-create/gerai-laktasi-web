<?php
// Halaman login admin. Tidak memakai database, hanya cek akun di config/config.php.
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
if (sudah_login()) redirect('index.php');
$cfgFile = __DIR__ . '/config/config.php';
if (!file_exists($cfgFile)) die('config/config.php belum ada. Salin config/config.example.php menjadi config/config.php lalu isi password.');
$cfg = require $cfgFile;
$err = ''; $user = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? ''); $pass = $_POST['password'] ?? '';
    if (login_benar($cfg, $user, $pass)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $user;
        redirect('index.php');
    }
    usleep(400000); // perlambat tebak-tebakan password
    $err = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - Gerai Laktasi</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="halaman-login">
  <div class="login-wrap">
    <section class="login-seni" aria-hidden="false">
      <div class="seni-teks">
        <div class="seni-logo"><span class="logo-bulat"></span>Gerai Laktasi</div>
        <h2>Semua kebutuhan si kecil, dalam satu dasbor.</h2>
      </div>
      <?php include __DIR__ . '/includes/seni_login.php'; ?>
    </section>
    <main class="login-kartu">
      <div class="login-logo"><span class="logo-bulat"></span>Gerai Laktasi</div>
      <h1>Masuk untuk lanjut</h1>
      <p class="login-sub">Kelola pesanan, produk, pelanggan, dan pengiriman.</p>
      <?php if ($err): ?><div class="login-err"><?= e($err) ?></div><?php endif; ?>
      <form method="post" autocomplete="off">
        <div class="login-field">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
          <input name="username" placeholder="Username" value="<?= e($user) ?>" autofocus required aria-label="Username">
        </div>
        <div class="login-field">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
          <input type="password" name="password" id="pw" placeholder="Password" required aria-label="Password">
          <button type="button" class="login-mata" onclick="var i=document.getElementById('pw');i.type=i.type==='password'?'text':'password'" title="Tampilkan / sembunyikan password" aria-label="Tampilkan password">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <button class="login-btn">Masuk</button>
      </form>
      <div class="login-kaki">Basis Data · Kelompok 6 · Paralel 2 · IPB</div>
    </main>
  </div>
</body>
</html>
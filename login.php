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
    <section class="login-kiri">
      <div class="login-brand"><span class="logo-bulat"></span>Gerai Laktasi</div>
      <div class="login-isi">
        <span class="login-lencana"><i></i>Admin Panel</span>
        <h1>Selamat datang <em>kembali</em></h1>
        <p class="login-sub">Masuk untuk mengelola toko hari ini.</p>
        <?php if ($err): ?><div class="login-err"><?= e($err) ?></div><?php endif; ?>
        <form method="post" autocomplete="off">
          <label class="login-lb" for="un">Username</label>
          <div class="login-field">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
            <input id="un" name="username" placeholder="Masukkan username" value="<?= e($user) ?>" autofocus required>
          </div>
          <label class="login-lb" for="pw">Password</label>
          <div class="login-field">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
            <input type="password" name="password" id="pw" placeholder="Masukkan password" required>
            <button type="button" class="login-mata" onclick="var i=document.getElementById('pw');i.type=i.type==='password'?'text':'password'" title="Tampilkan / sembunyikan password" aria-label="Tampilkan password">
              <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <button class="login-btn">Masuk ke Dasbor
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </button>
        </form>
      </div>
      <div class="login-kaki"><span>Basis Data · Kelompok 6</span><span>Paralel 2 · IPB</span></div>
    </section>
    <section class="login-foto">
      <img src="assets/img/login-ibu-bayi.jpg" alt="Ibu dan bayi">
      <div class="lf-sudut"><span class="logo-bulat"></span></div>
      <div class="lf-chip lf-c1"><i></i><b>Pesanan baru masuk</b><small>PS010 · 10:30 WIB</small></div>
      <div class="lf-chip lf-c1b">Dikemas · 10:30–11:00</div>
      <div class="lf-av"><span style="background:#1659d6">AD</span><span style="background:#14b8a6">SR</span><span style="background:#f43f5e">NH</span></div>
      <div class="lf-chip lf-kal"><div class="h"><span>Pengiriman minggu ini</span><span>Nov 2026</span></div>
        <div class="d"><div>Sen<b>23</b></div><div>Sel<b>24</b></div><div>Rab<b>25</b></div><div class="on">Kam<b>26</b></div><div>Jum<b>27</b></div><div>Sab<b>28</b></div><div>Min<b>29</b></div></div></div>
    </section>
  </div>
</body>
</html>
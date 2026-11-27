<?php
// Awal tiap halaman:
//   $base = '../'; $judul = 'Pelanggan'; $menu_aktif = 'pelanggan/index.php';
//   require __DIR__.'/../layout/header.php';
// $base = '' untuk halaman di folder utama (index.php), '../' untuk halaman di dalam subfolder.
require_once __DIR__ . '/../includes/helpers.php';
$base  = $base ?? '../';
$aktif = $menu_aktif ?? '';
$menu = [
  'index.php'            => ['Dashboard',  'dashboard'],
  'pesanan/index.php'    => ['Pesanan',    'pesanan'],
  'produk/index.php'     => ['Produk',     'produk'],
  'pelanggan/index.php'  => ['Pelanggan',  'pelanggan'],
  'pengiriman/index.php' => ['Pengiriman', 'pengiriman'],
  // Aktifkan setelah kelompok sepakat:
  // 'retur/index.php'      => ['Retur',      'retur'],
  // 'klaim/index.php'      => ['Klaim',      'klaim'],
];
$badge_pesanan = 0;
if (isset($pdo)) {
    try { $badge_pesanan = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Diproses'")->fetchColumn(); }
    catch (Throwable $e) { $badge_pesanan = 0; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? 'Gerai Laktasi') ?> - Gerai Laktasi</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body>
<input type="checkbox" id="navtoggle" class="navtoggle">
<div class="app">
  <aside class="sidebar">
    <a class="logo" href="<?= $base ?>index.php"><span class="logo-bulat"></span>Gerai Laktasi</a>
    <nav class="menu">
      <?php foreach ($menu as $url => [$label, $ik]): ?>
        <a href="<?= $base . $url ?>" class="<?= $aktif === $url ? 'aktif' : '' ?>">
          <?= ikon($ik) ?><span><?= e($label) ?></span>
          <?php if ($url === 'pesanan/index.php' && $badge_pesanan > 0): ?><em class="lencana"><?= $badge_pesanan ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-bawah">Basis Data · Kelompok 6<br>Paralel 2 · IPB</div>
  </aside>
  <div class="main">
    <header class="topbar">
      <label for="navtoggle" class="hamburger"><?= ikon('menu', 22) ?></label>
      <div class="topbar-kanan">
        <span class="muted"><?= date('d-m-Y') ?></span>
        <span class="avatar"><?= e(strtoupper(substr($_SESSION['admin'] ?? 'AD', 0, 2))) ?></span><span class="peran"><?= e($_SESSION['admin'] ?? 'Admin') ?></span>
        <form method="post" action="<?= $base ?>logout.php" class="form-keluar"><button class="btn-keluar" title="Keluar dari akun">Keluar</button></form>
      </div>
    </header>
    <main class="konten">
<?php flash_show(); ?>
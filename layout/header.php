<?php
// Awal tiap halaman:
//   $base = '../'; $judul = 'Pelanggan'; $menu_aktif = 'pelanggan/index.php';
//   require __DIR__.'/../layout/header.php';
// $base = '' untuk halaman di folder utama (index.php), '../' untuk halaman di dalam subfolder.
require_once __DIR__ . '/../includes/helpers.php';
$base  = $base ?? '../';
$aktif = $menu_aktif ?? '';
// Susunan menu: ['judul', teks] = judul bagian, ['sub', teks] = sub-judul kecil, [url, label, ikon] = tautan.
$menu = [
  ['index.php', 'Dashboard', 'dashboard'],
  ['judul', 'Pesanan'],
  ['pesanan/index.php', 'Daftar Pesanan', 'pesanan'],
  ['pengiriman/index.php', 'Pengiriman', 'pengiriman'],
  ['retur/index.php', 'Retur Pelanggan', 'retur'],
  ['judul', 'Produk & Stok'],
  ['produk/index.php', 'Daftar Produk', 'produk'],
  ['produk/riwayat.php', 'Riwayat Stok', 'stok'],
  ['judul', 'Pengadaan'],
  ['pengadaan/index.php', 'Daftar Pengadaan', 'pengadaan'],
  ['klaim/index.php', 'Klaim Supplier', 'klaim'],
  ['sub', 'Data Referensi'],
  ['supplier/index.php', 'Supplier', 'supplier'],
  ['forwarder/index.php', 'Forwarder', 'forwarder'],
  ['judul', 'Lainnya'],
  ['pelanggan/index.php', 'Pelanggan', 'pelanggan'],
  ['laporan/index.php', 'Laporan', 'laporan'],
];
$badge_pesanan = 0; $badge_retur = 0;
if (isset($pdo)) {
    try { $badge_pesanan = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Diproses'")->fetchColumn(); }
    catch (Throwable $e) { $badge_pesanan = 0; }
    try { $badge_retur = (int)$pdo->query("SELECT COUNT(*) FROM retur WHERE status_retur = 'Diajukan'")->fetchColumn(); }
    catch (Throwable $e) { $badge_retur = 0; }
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
      <?php foreach ($menu as $m): ?>
        <?php if ($m[0] === 'judul'): ?><div class="menu-judul"><?= e($m[1]) ?></div>
        <?php elseif ($m[0] === 'sub'): ?><div class="menu-sub"><?= e($m[1]) ?></div>
        <?php else: [$url, $label, $ik] = $m; ?>
          <a href="<?= $base . $url ?>" class="<?= $aktif === $url ? 'aktif' : '' ?>">
            <?= ikon($ik) ?><span><?= e($label) ?></span>
            <?php if ($url === 'pesanan/index.php' && $badge_pesanan > 0): ?><em class="lencana"><?= $badge_pesanan ?></em><?php endif; ?>
            <?php if ($url === 'retur/index.php' && $badge_retur > 0): ?><em class="lencana"><?= $badge_retur ?></em><?php endif; ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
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
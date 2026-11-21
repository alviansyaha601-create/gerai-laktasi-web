<?php
// Katalog produk dalam bentuk kartu. Cari, filter stok, urutkan.
$base = '../'; $judul = 'Produk'; $menu_aktif = 'produk/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_form.php';
$cari = trim($_GET['cari'] ?? ''); $f = $_GET['filter'] ?? ''; $urut = $_GET['urut'] ?? 'sku';
$sql = 'SELECT * FROM produk WHERE (produk_nama ILIKE :q OR sku ILIKE :q)';
if ($f === 'tipis') $sql .= ' AND jumlah_stok > 0 AND jumlah_stok < 30';
if ($f === 'habis') $sql .= ' AND jumlah_stok = 0';
$order = ['sku' => 'sku', 'nama' => 'produk_nama', 'termurah' => 'harga_jual ASC', 'termahal' => 'harga_jual DESC', 'stok' => 'jumlah_stok ASC'][$urut] ?? 'sku';
$st = $pdo->prepare("$sql ORDER BY $order"); $st->execute([':q' => "%$cari%"]); $rows = $st->fetchAll();
$total = (int)$pdo->query('SELECT COUNT(*) FROM produk')->fetchColumn();
$nilai = (int)$pdo->query('SELECT COALESCE(SUM(harga_beli_terakhir*jumlah_stok),0) FROM produk')->fetchColumn();
judul_halaman('Produk', '<a class="btn" href="create.php">' . ikon('plus', 16) . ' Tambah Produk</a>');
?>
<div class="card">
  <form method="get" class="cari-bar">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama produk atau SKU">
    <select name="filter" style="max-width:170px"><option value="">Semua stok</option><option value="tipis" <?= $f === 'tipis' ? 'selected' : '' ?>>Stok menipis (&lt; 30)</option><option value="habis" <?= $f === 'habis' ? 'selected' : '' ?>>Stok habis</option></select>
    <select name="urut" style="max-width:170px"><?php foreach (['sku' => 'Urut SKU', 'nama' => 'Nama A-Z', 'termurah' => 'Harga termurah', 'termahal' => 'Harga termahal', 'stok' => 'Stok tersedikit'] as $k => $l): ?><option value="<?= $k ?>" <?= $urut === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
    <button class="btn"><?= ikon('cari', 16) ?> Cari</button>
    <?php if ($cari !== '' || $f !== '' || $urut !== 'sku'): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?>
  </form>
  <div class="muted"><?= count($rows) ?> dari <?= $total ?> produk · nilai persediaan <b><?= rupiah($nilai) ?></b></div>
</div>
<div class="produk-grid">
<?php foreach ($rows as $r):
    $stok = (int)$r['jumlah_stok']; $u = foto_url($r['foto']); $ph = crc32($r['sku']) % 6;
    [$lbl, $cls] = $stok === 0 ? ['Habis', 'bad'] : ($stok < 30 ? ['Stok menipis', 'warn'] : ['Tersedia', 'ok']);
    $laba = (int)$r['harga_jual'] - (int)$r['harga_beli_terakhir']; ?>
  <div class="produk-kartu">
    <div class="produk-foto ph<?= $ph ?>">
      <?php if ($u): ?><img src="<?= e($u) ?>" alt="<?= e($r['produk_nama']) ?>"><?php else: ?><span class="ph-ikon"><?= ikon('produk', 64) ?></span><?php endif; ?>
      <span class="pill <?= $cls ?> produk-status"><?= $lbl ?></span><span class="produk-sku"><?= e($r['sku']) ?></span>
    </div>
    <div class="produk-isi">
      <h3><?= e($r['produk_nama']) ?></h3>
      <p class="produk-desk"><?= e($r['produk_deskripsi'] ?? '') ?></p>
      <div class="produk-harga"><?= rupiah($r['harga_jual']) ?></div>
      <div class="muted">Modal <?= rupiah($r['harga_beli_terakhir']) ?> · Laba <b class="<?= $laba >= 0 ? 'hijau' : 'merah' ?>"><?= rupiah($laba) ?></b></div>
      <div class="stok-baris"><span>Stok <b><?= $stok ?></b></span><span class="muted">diperbarui <?= e(date('d-m-Y', strtotime($r['tanggal_pembaruan']))) ?></span></div>
      <div class="bar-latar"><div class="bar-isi s-<?= $cls ?>" style="width:<?= min(100, round($stok / 60 * 100)) ?>%"></div></div>
      <div class="produk-aksi">
        <a class="btn kecil edit" href="edit.php?id=<?= e($r['sku']) ?>"><?= ikon('edit', 14) ?> Edit</a>
        <form method="post" action="delete.php" onsubmit="return confirm('Hapus produk <?= e($r['produk_nama']) ?>?')"><input type="hidden" name="id" value="<?= e($r['sku']) ?>"><button class="btn kecil hapus"><?= ikon('hapus', 14) ?> Hapus</button></form>
      </div>
    </div>
  </div>
<?php endforeach; if (!$rows): ?><div class="card kosong" style="grid-column:1/-1">Produk tidak ditemukan.</div><?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
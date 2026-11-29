<?php
// Riwayat Stok: pergerakan stok per produk yang dihitung dari pesanan, pengadaan, retur, dan klaim.
$base = '../'; $judul = 'Riwayat Stok'; $menu_aktif = 'produk/riwayat.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/riwayat_stok.php';
[$dari, $sampai] = periode_dari_get();
$sku = $_GET['sku'] ?? ''; $jenis = $_GET['jenis'] ?? '';
$produk = $pdo->query('SELECT sku, produk_nama, jumlah_stok FROM produk ORDER BY sku')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
if ($sku !== '' && !isset($produk[$sku])) $sku = '';
$JENIS = ['Penjualan', 'Pengadaan', 'Retur', 'Klaim'];
if (!in_array($jenis, $JENIS, true)) $jenis = '';
$rows = riwayat_stok($pdo, $dari, $sampai, $sku, $jenis);
$masuk = $keluar = 0; $tak = 0;
foreach ($rows as $r) { if ($r['delta'] === null) $tak++; elseif ($r['delta'] > 0) $masuk += $r['delta']; else $keluar += -$r['delta']; }
$tercatat = null;
if ($sku !== '') {   // selisih terhadap stok sekarang hanya bermakna untuk satu produk dan seluruh riwayat
    $all = riwayat_stok($pdo, '0001-01-01', '9999-12-31', $sku);
    $tercatat = 0; foreach ($all as $r) if ($r['delta'] !== null) $tercatat += (int)$r['delta'];
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Riwayat Stok');
?>
<div class="card">
  <form method="get" class="cari-bar">
    <select name="sku" style="max-width:280px"><option value="">Semua produk</option><?php foreach ($produk as $k => $p): ?><option value="<?= e($k) ?>" <?= $sku === $k ? 'selected' : '' ?>><?= e($k . ' · ' . $p['produk_nama']) ?></option><?php endforeach; ?></select>
    <select name="jenis" style="max-width:170px"><option value="">Semua jenis</option><?php opsi($JENIS, $jenis); ?></select>
    <input type="date" name="dari" value="<?= e($dari) ?>" style="max-width:160px"><input type="date" name="sampai" value="<?= e($sampai) ?>" style="max-width:160px">
    <button class="btn"><?= ikon('cari', 16) ?> Terapkan</button><a class="btn abu" href="riwayat.php">Reset</a>
  </form>
  <div class="ringkas-bayar" style="margin-bottom:14px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
    <div><span>Stok masuk</span><b>+<?= (int)$masuk ?></b></div>
    <div><span>Stok keluar</span><b>-<?= (int)$keluar ?></b></div>
    <div><span>Selisih periode</span><b><?= $masuk - $keluar >= 0 ? '+' : '' ?><?= (int)($masuk - $keluar) ?></b></div>
    <?php if ($sku !== ''): ?><div><span>Stok sekarang</span><b><?= (int)$produk[$sku]['jumlah_stok'] ?></b></div><?php endif; ?>
  </div>
  <?php if ($tercatat !== null): $awal = (int)$produk[$sku]['jumlah_stok'] - $tercatat; ?>
    <p class="muted" style="margin-top:0">Seluruh dokumen <?= e($sku) ?> menghasilkan <?= $tercatat >= 0 ? '+' : '' ?><?= $tercatat ?>, sedangkan stok sekarang <?= (int)$produk[$sku]['jumlah_stok'] ?>. Selisihnya (<b><?= $awal >= 0 ? '+' : '' ?><?= $awal ?></b>).</p>
  <?php endif; ?>
  <?php if ($tak > 0): ?><p class="muted" style="margin-top:0"><?= $tak ?> baris pengadaan berstatus "Diterima Sebagian" tidak punya jumlah layak yang tercatat, jadi tidak dihitung (ditandai "tidak tercatat").</p><?php endif; ?>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>Tanggal</th><th>Produk</th><th>Jenis</th><th>Dokumen</th><th class="angka">Perubahan stok</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td style="white-space:nowrap"><?= e(date('d-m-Y', strtotime($r['tanggal']))) ?></td><td><b><?= e($r['sku']) ?></b> <?= e($r['produk_nama']) ?></td><td><?= e($r['jenis']) ?></td>
        <td><a href="../<?= e($r['url']) ?>"><?= e($r['ref']) ?></a></td>
        <td class="angka"><?php if ($r['delta'] === null): ?><span class="muted">tidak tercatat</span><?php else: ?><b style="color:<?= $r['delta'] > 0 ? 'var(--ok, #0a8f5b)' : 'var(--bahaya, #d6334c)' ?>"><?= $r['delta'] > 0 ? '+' : '' ?><?= (int)$r['delta'] ?></b><?php endif; ?></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="kosong">Tidak ada pergerakan stok pada filter ini.</td></tr><?php endif; ?>
    </tbody></table></div>
  <details class="cara-hitung"><summary>Cara hitung</summary>
    <p>Dihitung dari pesanan (tidak batal), pengadaan diterima, retur disetujui/selesai, dan klaim selesai. Pesanan yang dibatalkan tidak dihitung karena stoknya sudah dikembalikan.</p>
    <p>Jika stok sekarang berbeda dari total dokumen, selisihnya adalah stok awal, koreksi manual, atau data awal yang tidak tercatat sebagai dokumen.</p>
  </details>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
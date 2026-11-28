<?php
// Laporan Persediaan: kondisi stok saat ini + stok masuk/keluar dalam periode (dari Riwayat Stok).
$base = '../'; $judul = 'Laporan Persediaan'; $menu_aktif = 'laporan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_umum.php';
[$dari, $sampai] = periode_dari_get();
$produk = $pdo->query('SELECT sku, produk_nama, jumlah_stok, harga_beli_terakhir, harga_jual FROM produk ORDER BY sku')->fetchAll();
$gerak = riwayat_stok_ringkas($pdo, $dari, $sampai);
$nilai = 0; $habis = 0; $tipis = 0; $potensi = 0;
foreach ($produk as $p) {
    $nilai += $p['jumlah_stok'] * $p['harga_beli_terakhir']; $potensi += $p['jumlah_stok'] * $p['harga_jual'];
    if ((int)$p['jumlah_stok'] === 0) $habis++; elseif ($p['jumlah_stok'] < 30) $tipis++;
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Laporan');
tab_laporan('persediaan.php', $dari, $sampai);
filter_periode($dari, $sampai, 'Stok dan nilai adalah kondisi saat ini. Kolom masuk/keluar dihitung dari Riwayat Stok dalam periode.');
?>
<div class="card"><h2>Ringkasan Persediaan</h2>
  <div class="ringkas-bayar" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
    <?php kartu('Jumlah produk', count($produk) . ' SKU', '../produk/index.php'); ?>
    <?php kartu('Nilai persediaan (harga beli)', rupiah($nilai)); ?>
    <?php kartu('Potensi nilai jual', rupiah($potensi)); ?>
    <?php kartu('Stok menipis (1-29)', $tipis . ' produk', '../produk/index.php?filter=tipis'); ?>
    <?php kartu('Stok habis', $habis . ' produk', '../produk/index.php?filter=habis'); ?>
  </div>
</div>
<div class="card"><h2>Stok per Produk</h2>
  <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>SKU</th><th>Produk</th><th class="angka">Stok</th><th>Status</th><th class="angka">Nilai (harga beli)</th><th class="angka">Masuk</th><th class="angka">Keluar</th><th>Riwayat</th></tr></thead><tbody>
  <?php foreach ($produk as $p): $s = (int)$p['jumlah_stok']; $g = $gerak[$p['sku']] ?? ['masuk' => 0, 'keluar' => 0]; [$lbl, $cls] = $s === 0 ? ['Habis', 'bad'] : ($s < 30 ? ['Menipis', 'warn'] : ['Aman', 'ok']); ?>
    <tr><td><b><?= e($p['sku']) ?></b></td><td><?= e($p['produk_nama']) ?></td><td class="angka"><b><?= $s ?></b></td><td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
      <td class="angka"><?= rupiah($s * $p['harga_beli_terakhir']) ?></td><td class="angka">+<?= (int)$g['masuk'] ?></td><td class="angka">-<?= (int)$g['keluar'] ?></td>
      <td><a class="btn kecil edit" href="../produk/riwayat.php<?= e(qs_periode($dari, $sampai, ['sku' => $p['sku']])) ?>">Lihat</a></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
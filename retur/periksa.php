<?php
// Terima & periksa barang retur: tentukan kondisi, lalu setujui atau tolak.
$base = '../'; $judul = 'Terima & Periksa Retur'; $menu_aktif = 'retur/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT r.*, d.pesanan_id, d.sku, d.jumlah_barang, d.harga_satuan, pr.produk_nama, pr.jumlah_stok, pl.pelanggan_nama
    FROM retur r JOIN detail_pesanan d ON d.detail_pesanan_id = r.detail_pesanan_id JOIN produk pr ON pr.sku = d.sku
    JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id WHERE r.retur_id = ?');
$st->execute([$id]); $r = $st->fetch();
if (!$r) { flash('err', 'Retur tidak ditemukan.'); redirect('index.php'); }
if ($r['status_retur'] !== 'Diajukan') { flash('err', "Retur $id sudah diperiksa (status {$r['status_retur']})."); redirect('index.php'); }
require __DIR__ . '/../layout/header.php';
judul_halaman("Terima & Periksa Retur $id", '<a class="btn abu" href="index.php">Kembali</a>');
?>
<div class="grid g2">
  <div class="card"><h2>Data Retur</h2>
    <div class="mini"><span>Pesanan</span><b><a href="../pesanan/detail.php?id=<?= e($r['pesanan_id']) ?>"><?= e($r['pesanan_id']) ?></a> · <?= e($r['pelanggan_nama']) ?></b></div>
    <div class="mini"><span>Produk</span><b><?= e($r['sku'] . ' · ' . $r['produk_nama']) ?></b></div>
    <div class="mini"><span>Jumlah diretur</span><b><?= (int)$r['jumlah_retur'] ?> dari <?= (int)$r['jumlah_barang'] ?></b></div>
    <div class="mini"><span>Nilai barang</span><b><?= rupiah($r['jumlah_retur'] * $r['harga_satuan']) ?></b></div>
    <div class="mini"><span>Tanggal / alasan</span><b style="text-align:right"><?= e(date('d-m-Y', strtotime($r['tanggal_retur']))) ?> · <?= e($r['alasan_retur']) ?></b></div>
    <div class="mini"><span>Stok produk sekarang</span><b><?= (int)$r['jumlah_stok'] ?></b></div>
  </div>
  <form method="post" action="aksi.php" class="card"><h2>Hasil Pemeriksaan</h2>
    <input type="hidden" name="id" value="<?= e($id) ?>">
    <label>Kondisi barang yang diterima</label><select name="kondisi"><?php opsi(KONDISI_RETUR, 'Baik'); ?></select>
    <label>Jenis penyelesaian</label><select name="penyelesaian"><?php opsi(PENYELESAIAN_RETUR, $r['jenis_penyelesaian']); ?></select>
    <p class="dampak-stok" id="dampak" data-stok="<?= (int)$r['jumlah_stok'] ?>" data-jml="<?= (int)$r['jumlah_retur'] ?>"></p>
    <div class="form-aksi"><button class="btn" name="aksi" value="setuju">Setujui Retur</button><button class="btn bahaya" name="aksi" value="tolak" onclick="return confirm('Tolak retur ini?')">Tolak</button></div>
  </form>
</div>
<script>
(function () {
  var kon = document.querySelector('[name=kondisi]'), pen = document.querySelector('[name=penyelesaian]'), el = document.getElementById('dampak');
  var stok = +el.dataset.stok, jml = +el.dataset.jml;
  function hitung() {
    var d = (kon.value === 'Baik' ? jml : 0) - (pen.value === 'Tukar Barang' ? jml : 0), t;
    if (d > 0) t = 'Jika disetujui: stok bertambah ' + d + ' unit (' + stok + ' → ' + (stok + d) + ').';
    else if (d < 0) t = 'Jika disetujui: stok berkurang ' + (-d) + ' unit untuk barang pengganti (' + stok + ' → ' + (stok + d) + ').';
    else t = 'Jika disetujui: stok tidak berubah (' + stok + ' unit).';
    el.textContent = t + ' Jika ditolak: stok tidak berubah.';
  }
  kon.addEventListener('change', hitung); pen.addEventListener('change', hitung); hitung();
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
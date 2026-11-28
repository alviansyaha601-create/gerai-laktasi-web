<?php
// Rincian pengadaan + alur: Dipesan -> Dalam Pengiriman -> Terima Barang (satu kali).
$base = '../'; $judul = 'Detail Pengadaan'; $menu_aktif = 'pengadaan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/pengadaan_aksi.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare("SELECT p.*, s.supplier_nama, s.supplier_kontak, f.forwarder_nama,
    CASE WHEN dn.supplier_id IS NOT NULL THEN 'Dalam Negeri' ELSE 'Luar Negeri' END AS jenis
    FROM pengadaan p JOIN supplier s ON s.supplier_id = p.supplier_id LEFT JOIN forwarder f ON f.forwarder_id = p.forwarder_id
    LEFT JOIN dalam_negeri dn ON dn.supplier_id = s.supplier_id WHERE p.pengadaan_id = ?");
$st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pengadaan tidak ditemukan.'); redirect('index.php'); }
$it = $pdo->prepare('SELECT d.*, pr.produk_nama, k.klaim_id, k.jumlah_rusak, k.status_klaim
    FROM detail_pengadaan d JOIN produk pr ON pr.sku = d.sku LEFT JOIN klaim k ON k.detail_pengadaan_id = d.detail_pengadaan_id
    WHERE d.pengadaan_id = ? ORDER BY d.detail_pengadaan_id');
$it->execute([$id]); $items = $it->fetchAll();
$belum = in_array($p['status_penerimaan'], ['Dipesan', 'Dalam Pengiriman'], true);
$langkah = ['Dipesan', 'Dalam Pengiriman', 'Diterima'];
$idx = $p['status_penerimaan'] === 'Diterima Sebagian' ? 2 : array_search($p['status_penerimaan'], $langkah, true);
require __DIR__ . '/../layout/header.php';
judul_halaman('Pengadaan ' . $p['pengadaan_id'], '<a class="btn abu" href="index.php">Kembali</a>');
?>
<div class="grid g2">
  <div class="card"><h2>Informasi Pengadaan</h2>
    <div class="mini"><span>Tanggal</span><b><?= e(date('d-m-Y', strtotime($p['tanggal_pengadaan']))) ?></b></div>
    <div class="mini"><span>Supplier</span><b><?= e($p['supplier_nama']) ?> (<?= e($p['supplier_id']) ?>)</b></div>
    <div class="mini"><span>Jenis / kontak</span><b><?= e($p['jenis']) ?> · <?= e($p['supplier_kontak']) ?></b></div>
    <div class="mini"><span>Forwarder</span><b><?= e($p['forwarder_nama'] ?? '-') ?></b></div>
    <div class="mini"><span>Status penerimaan</span><b><?= badge($p['status_penerimaan']) ?></b></div>
    <div class="mini"><span>Total pengadaan</span><b><?= rupiah($p['total_pengadaan']) ?></b></div>
  </div>
  <div class="card" id="aksi"><h2>Alur Pengadaan</h2>
    <div class="alur">
      <?php foreach ($langkah as $i => $l): $kls = (!$belum || $i < $idx) ? 'selesai' : ($i === $idx ? 'aktif' : ''); ?>
        <div class="langkah <?= $kls ?>"><i><?= $i + 1 ?></i><span><?= e($i === 2 && $p['status_penerimaan'] === 'Diterima Sebagian' ? 'Diterima Sebagian' : $l) ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php if ($p['status_penerimaan'] === 'Dipesan'): ?>
      <form method="post" action="aksi.php" class="aksi-baris"><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="aksi" value="kirim">
        <button class="btn">Tandai Dalam Pengiriman</button><span class="muted">Barang sudah dikirim supplier, belum sampai.</span></form>
    <?php elseif ($belum): ?>
      <p class="muted" style="margin:0">Barang dalam perjalanan. Catat penerimaan di formulir di bawah saat barang tiba.</p>
    <?php else: ?>
      <p class="muted" style="margin:0">Penerimaan sudah dicatat (<?= e($p['status_penerimaan']) ?>). Penerimaan hanya bisa dicatat satu kali.</p>
    <?php endif; ?>
  </div>
</div>

<?php if ($belum): ?>
<form method="post" action="aksi.php" class="card" onsubmit="return confirm('Catat penerimaan barang? Ini hanya bisa dilakukan satu kali dan langsung menambah stok.')">
  <input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="aksi" value="terima">
  <h2>Terima Barang <small>isi jumlah layak dan rusak per produk; yang rusak otomatis jadi Klaim Supplier</small></h2>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>Produk</th><th class="angka">Dipesan</th><th class="angka">Harga beli</th><th>Layak (masuk stok)</th><th>Rusak</th><th>Alasan rusak</th></tr></thead>
    <tbody>
    <?php foreach ($items as $d): $k = $d['detail_pengadaan_id']; ?>
      <tr><td><b><?= e($d['sku']) ?></b> <?= e($d['produk_nama']) ?></td><td class="angka"><?= (int)$d['jumlah_barang'] ?></td><td class="angka"><?= rupiah($d['harga_beli']) ?></td>
        <td><input name="layak[<?= e($k) ?>]" value="<?= (int)$d['jumlah_barang'] ?>" inputmode="numeric" style="width:90px"></td>
        <td><input name="rusak[<?= e($k) ?>]" value="0" inputmode="numeric" style="width:80px"></td>
        <td><input name="alasan[<?= e($k) ?>]" placeholder="wajib jika ada yang rusak" maxlength="100"></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <p class="muted">Layak + rusak tidak boleh melebihi jumlah dipesan. Kalau total yang diterima kurang dari pesanan, status menjadi "Diterima Sebagian".</p>
  <div class="form-aksi"><button class="btn">Catat Penerimaan</button></div>
</form>
<?php endif; ?>

<div class="card"><h2>Item Pengadaan</h2>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>ID Detail</th><th>SKU</th><th>Produk</th><th class="angka">Jumlah</th><th class="angka">Harga beli</th><th class="angka">Subtotal</th><th>Klaim</th></tr></thead>
    <tbody>
    <?php foreach ($items as $d): ?>
      <tr><td><b><?= e($d['detail_pengadaan_id']) ?></b></td><td><?= e($d['sku']) ?></td><td><?= e($d['produk_nama']) ?></td>
        <td class="angka"><?= (int)$d['jumlah_barang'] ?></td><td class="angka"><?= rupiah($d['harga_beli']) ?></td><td class="angka"><?= rupiah($d['subtotal']) ?></td>
        <td><?php if ($d['klaim_id']): ?><a href="../klaim/index.php?cari=<?= e($d['klaim_id']) ?>"><?= e($d['klaim_id']) ?></a> · <?= (int)$d['jumlah_rusak'] ?> rusak · <?= badge($d['status_klaim']) ?><?php elseif (!$belum): ?><a class="btn kecil edit" href="../klaim/ajukan.php?detail=<?= e($d['detail_pengadaan_id']) ?>">Ajukan Klaim</a><?php else: ?><span class="muted">-</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
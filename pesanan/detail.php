<?php
// Rincian satu pesanan: info, item (detail_pesanan), pembayaran, pengiriman.
$base = '../'; $judul = 'Detail Pesanan'; $menu_aktif = 'pesanan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT ps.*, pl.pelanggan_nama, pl.pelanggan_nomor_hp, pl.pelanggan_alamat, sl.saluran_nama,
        pg.nomor_resi, pg.nama_ekspedisi, pg.tanggal_kirim, pg.status_pengiriman
    FROM pesanan ps JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id JOIN saluran sl ON sl.saluran_id = ps.saluran_id
    LEFT JOIN pengiriman pg ON pg.pengiriman_id = ps.pengiriman_id WHERE ps.pesanan_id = ?');
$st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('index.php'); }
$it = $pdo->prepare('SELECT d.*, pr.produk_nama FROM detail_pesanan d JOIN produk pr ON pr.sku = d.sku WHERE d.pesanan_id = ? ORDER BY d.detail_pesanan_id');
$it->execute([$id]); $items = $it->fetchAll();
require __DIR__ . '/../layout/header.php';
judul_halaman('Pesanan ' . $p['pesanan_id'], '<a class="btn" href="edit.php?id=' . e($p['pesanan_id']) . '">' . ikon('edit', 16) . ' Edit</a><a class="btn abu" href="index.php">Kembali</a>');
?>
<div class="grid g2">
  <div class="card"><h2>Informasi Pesanan</h2>
    <div class="mini"><span>Waktu pesanan</span><b><?= e(date('d-m-Y H:i', strtotime($p['waktu_pesanan']))) ?></b></div>
    <div class="mini"><span>Status pesanan</span><b><?= badge($p['status_pesanan']) ?></b></div>
    <div class="mini"><span>Saluran</span><b><?= e($p['saluran_nama']) ?></b></div>
    <div class="mini"><span>Pelanggan</span><b><?= e($p['pelanggan_nama']) ?> (<?= e($p['pelanggan_id']) ?>)</b></div>
    <div class="mini"><span>No HP</span><b><?= e($p['pelanggan_nomor_hp']) ?></b></div>
    <div class="mini"><span>Alamat</span><b style="text-align:right"><?= e($p['pelanggan_alamat']) ?></b></div>
  </div>
  <div class="card"><h2>Pembayaran &amp; Pengiriman</h2>
    <div class="mini"><span>Total pesanan</span><b><?= rupiah($p['total_pesanan']) ?></b></div>
    <div class="mini"><span>Potongan voucher</span><b><?= rupiah($p['potongan_voucher']) ?></b></div>
    <div class="mini"><span>Jumlah pembayaran</span><b><?= $p['jumlah_pembayaran'] === null ? '-' : rupiah($p['jumlah_pembayaran']) ?></b></div>
    <div class="mini"><span>Status pembayaran</span><b><?= badge($p['status_pembayaran']) ?></b></div>
    <div class="mini"><span>Metode / tanggal</span><b><?= e($p['metode_pembayaran'] ?? '-') ?> · <?= $p['tanggal_pembayaran'] ? e(date('d-m-Y', strtotime($p['tanggal_pembayaran']))) : '-' ?></b></div>
    <div class="mini"><span>Pengiriman</span><b><?= $p['pengiriman_id'] ? e("{$p['nama_ekspedisi']} · {$p['nomor_resi']}") . ' ' . badge($p['status_pengiriman']) : 'Belum ada' ?></b></div>
  </div>
</div>
<div class="card"><h2>Item Pesanan</h2>
  <div class="tabel-scroll"><table class="tabel">
    <thead><tr><th>ID Detail</th><th>SKU</th><th>Produk</th><th class="angka">Jumlah</th><th class="angka">Harga satuan</th><th class="angka">Subtotal</th><th>Bonus</th></tr></thead>
    <tbody>
    <?php foreach ($items as $d): ?>
      <tr><td><b><?= e($d['detail_pesanan_id']) ?></b></td><td><?= e($d['sku']) ?></td><td><?= e($d['produk_nama']) ?></td>
        <td class="angka"><?= (int)$d['jumlah_barang'] ?></td><td class="angka"><?= rupiah($d['harga_satuan']) ?></td><td class="angka"><?= rupiah($d['subtotal']) ?></td><td><?= e($d['bonus_barang']) ?></td></tr>
    <?php endforeach; if (!$items): ?><tr><td colspan="7" class="kosong">Belum ada item.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
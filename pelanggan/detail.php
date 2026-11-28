<?php
// Detail pelanggan + riwayat pesanannya.
$base = '../'; $judul = 'Detail Pelanggan'; $menu_aktif = 'pelanggan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM pelanggan WHERE pelanggan_id = ?'); $st->execute([$id]); $pl = $st->fetch();
if (!$pl) { flash('err', 'Pelanggan tidak ditemukan.'); redirect('index.php'); }
$q = $pdo->prepare("SELECT ps.*, sl.saluran_nama, (ps.total_pesanan - ps.potongan_voucher) AS tagihan,
        (SELECT COUNT(*) FROM detail_pesanan d WHERE d.pesanan_id = ps.pesanan_id) AS jml_item
    FROM pesanan ps JOIN saluran sl ON sl.saluran_id = ps.saluran_id WHERE ps.pelanggan_id = ? ORDER BY ps.waktu_pesanan DESC, ps.pesanan_id DESC");
$q->execute([$id]); $rows = $q->fetchAll();
$aktif = array_filter($rows, fn($r) => $r['status_pesanan'] !== 'Dibatalkan');
$total = array_sum(array_map(fn($r) => (float)$r['tagihan'], $aktif));
$dibayar = array_sum(array_map(fn($r) => $r['status_pembayaran'] === 'Lunas' ? (float)$r['jumlah_pembayaran'] : 0, $aktif));
require __DIR__ . '/../layout/header.php';
judul_halaman('Pelanggan ' . $pl['pelanggan_id'], '<a class="btn abu" href="index.php">Kembali</a> <a class="btn" href="../pesanan/create.php">' . ikon('plus', 16) . ' Pesanan Baru</a>');
?>
<div class="grid g2">
  <div class="card"><h2>Data Pelanggan</h2>
    <div class="mini"><span>Nama</span><b><?= e($pl['pelanggan_nama']) ?></b></div>
    <div class="mini"><span>No HP</span><b><?= e($pl['pelanggan_nomor_hp']) ?></b></div>
    <div class="mini"><span>Alamat</span><b style="text-align:right"><?= e($pl['pelanggan_alamat']) ?></b></div>
  </div>
  <div class="card"><h2>Ringkasan Pesanan <small>tidak termasuk yang dibatalkan</small></h2>
    <div class="mini"><span>Jumlah pesanan</span><b><?= count($aktif) ?> dari <?= count($rows) ?></b></div>
    <div class="mini"><span>Total tagihan</span><b><?= rupiah($total) ?></b></div>
    <div class="mini"><span>Sudah dibayar (Lunas)</span><b><?= rupiah($dibayar) ?></b></div>
    <div class="mini"><span>Belum dibayar</span><b><?= rupiah($total - $dibayar) ?></b></div>
  </div>
</div>
<div class="card"><h2>Riwayat Pesanan</h2>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>ID</th><th>Waktu</th><th>Saluran</th><th class="angka">Item</th><th class="angka">Tagihan</th><th class="angka">Dibayar</th><th>Status</th><th>Pembayaran</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><a href="../pesanan/detail.php?id=<?= e($r['pesanan_id']) ?>"><b><?= e($r['pesanan_id']) ?></b></a></td>
        <td style="white-space:nowrap"><?= e(date('d-m-Y H:i', strtotime($r['waktu_pesanan']))) ?></td><td><?= e($r['saluran_nama']) ?></td>
        <td class="angka"><?= (int)$r['jml_item'] ?></td><td class="angka"><?= rupiah($r['tagihan']) ?></td>
        <td class="angka"><?= $r['status_pembayaran'] === 'Lunas' ? rupiah($r['jumlah_pembayaran']) : '-' ?></td>
        <td><?= badge($r['status_pesanan']) ?></td><td><?= badge($r['status_pembayaran']) ?></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="kosong">Pelanggan ini belum punya pesanan.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
<?php
// Laporan Penjualan (periode berdasarkan tanggal pesanan).
$base = '../'; $judul = 'Laporan Penjualan'; $menu_aktif = 'laporan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_umum.php';
[$dari, $sampai] = periode_dari_get();
$P = [':dari' => $dari, ':sampai' => $sampai];
$q = function (string $sql, array $par = null) use ($pdo, $P) { $s = $pdo->prepare($sql); $s->execute($par ?? $P); return $s; };
$W = "ps.waktu_pesanan::date BETWEEN :dari AND :sampai";
$tot = $q("SELECT COUNT(*) AS n, COALESCE(SUM(total_pesanan - potongan_voucher),0) AS nilai, COALESCE(SUM(potongan_voucher),0) AS voucher,
            COALESCE(SUM(jumlah_pembayaran) FILTER (WHERE status_pembayaran = 'Lunas'),0) AS lunas
          FROM pesanan ps WHERE $W AND ps.status_pesanan <> 'Dibatalkan'")->fetch();
$batal = (int)$q("SELECT COUNT(*) FROM pesanan ps WHERE $W AND ps.status_pesanan = 'Dibatalkan'")->fetchColumn();
$refund = (float)$q("SELECT COALESCE(SUM(r.jumlah_retur * d.harga_satuan),0) FROM retur r JOIN detail_pesanan d ON d.detail_pesanan_id = r.detail_pesanan_id
          JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id WHERE $W AND r.jenis_penyelesaian = 'Refund' AND r.status_retur IN ('Disetujui','Selesai')
          AND ps.status_pembayaran = 'Lunas' AND ps.status_pesanan <> 'Dibatalkan'")->fetchColumn();
$bersih = (float)$tot['lunas'] - $refund;
$status = $q("SELECT status_pesanan, COUNT(*) AS n, COALESCE(SUM(total_pesanan - potongan_voucher),0) AS nilai FROM pesanan ps WHERE $W GROUP BY status_pesanan ORDER BY n DESC")->fetchAll();
$saluran = $q("SELECT sl.saluran_nama, COUNT(*) AS n, SUM(ps.total_pesanan - ps.potongan_voucher) AS nilai FROM pesanan ps JOIN saluran sl ON sl.saluran_id = ps.saluran_id
          WHERE $W AND ps.status_pesanan <> 'Dibatalkan' GROUP BY sl.saluran_nama ORDER BY nilai DESC")->fetchAll();
$produk = $q("SELECT p.sku, p.produk_nama, SUM(d.jumlah_barang) AS terjual, COALESCE(SUM(rt.jumlah_retur) FILTER (WHERE rt.status_retur IN ('Disetujui','Selesai')),0) AS diretur, SUM(d.subtotal) AS omzet
          FROM detail_pesanan d JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id AND ps.status_pesanan <> 'Dibatalkan' JOIN produk p ON p.sku = d.sku
          LEFT JOIN retur rt ON rt.detail_pesanan_id = d.detail_pesanan_id WHERE $W GROUP BY p.sku, p.produk_nama ORDER BY terjual DESC, p.sku")->fetchAll();
$daftar = $q("SELECT ps.pesanan_id, ps.waktu_pesanan, pl.pelanggan_nama, sl.saluran_nama, (ps.total_pesanan - ps.potongan_voucher) AS tagihan, ps.status_pesanan, ps.status_pembayaran
          FROM pesanan ps JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id JOIN saluran sl ON sl.saluran_id = ps.saluran_id WHERE $W ORDER BY ps.waktu_pesanan DESC, ps.pesanan_id DESC")->fetchAll();
require __DIR__ . '/../layout/header.php';
judul_halaman('Laporan');
tab_laporan('index.php', $dari, $sampai);
filter_periode($dari, $sampai, '', 'Tanggal pesanan');
$lp = 'pesanan/index.php' . qs_periode($dari, $sampai);
?>
<div class="card"><h2>Ringkasan Penjualan</h2>
  <div class="ringkas-bayar" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
    <?php kartu('Pesanan aktif', (int)$tot['n'] . ' pesanan', '../' . $lp); ?>
    <?php kartu('Nilai pesanan (setelah voucher)', rupiah($tot['nilai']), '../' . $lp); ?>
    <?php kartu('Pembayaran lunas', rupiah($tot['lunas']), '../' . $lp . '&bayar=Lunas'); ?>
    <?php kartu('Refund retur', '- ' . rupiah($refund), '../retur/index.php'); ?>
    <?php kartu('Penjualan bersih', rupiah($bersih)); ?>
  </div>
  <p class="muted" style="margin-bottom:0">Voucher dalam periode: <?= rupiah($tot['voucher']) ?> · Pesanan dibatalkan: <?= $batal ?>.</p>
</div>
<div class="grid g2">
  <div class="card"><h2>Per Status Pesanan</h2>
    <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Status</th><th class="angka">Pesanan</th><th class="angka">Nilai</th></tr></thead><tbody>
    <?php foreach ($status as $r): ?><tr><td><a href="../<?= e($lp . '&status=' . urlencode($r['status_pesanan'])) ?>"><?= badge($r['status_pesanan']) ?></a></td><td class="angka"><?= (int)$r['n'] ?></td><td class="angka"><?= rupiah($r['nilai']) ?></td></tr>
    <?php endforeach; if (!$status): ?><tr><td colspan="3" class="kosong">Tidak ada pesanan.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card"><h2>Per Saluran</h2>
    <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Saluran</th><th class="angka">Pesanan</th><th class="angka">Nilai</th></tr></thead><tbody>
    <?php foreach ($saluran as $r): ?><tr><td><?= e($r['saluran_nama']) ?></td><td class="angka"><?= (int)$r['n'] ?></td><td class="angka"><?= rupiah($r['nilai']) ?></td></tr>
    <?php endforeach; if (!$saluran): ?><tr><td colspan="3" class="kosong">Tidak ada data.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
<div class="card"><h2>Per Produk</h2>
  <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>SKU</th><th>Produk</th><th class="angka">Terjual</th><th class="angka">Retur</th><th class="angka">Terjual bersih</th><th class="angka">Omzet</th></tr></thead><tbody>
  <?php foreach ($produk as $r): ?><tr><td><b><?= e($r['sku']) ?></b></td><td><?= e($r['produk_nama']) ?></td><td class="angka"><?= (int)$r['terjual'] ?></td><td class="angka"><?= (int)$r['diretur'] ?></td><td class="angka"><b><?= (int)$r['terjual'] - (int)$r['diretur'] ?></b></td><td class="angka"><?= rupiah($r['omzet']) ?></td></tr>
  <?php endforeach; if (!$produk): ?><tr><td colspan="6" class="kosong">Tidak ada penjualan pada periode ini.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="card"><h2>Pesanan dalam Periode <small><?= count($daftar) ?> pesanan</small></h2>
  <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>ID</th><th>Waktu</th><th>Pelanggan</th><th>Saluran</th><th class="angka">Tagihan</th><th>Status</th><th>Pembayaran</th></tr></thead><tbody>
  <?php foreach ($daftar as $r): ?><tr><td><a href="../pesanan/detail.php?id=<?= e($r['pesanan_id']) ?>"><b><?= e($r['pesanan_id']) ?></b></a></td><td style="white-space:nowrap"><?= e(date('d-m-Y H:i', strtotime($r['waktu_pesanan']))) ?></td><td><?= e($r['pelanggan_nama']) ?></td><td><?= e($r['saluran_nama']) ?></td><td class="angka"><?= rupiah($r['tagihan']) ?></td><td><?= badge($r['status_pesanan']) ?></td><td><?= badge($r['status_pembayaran']) ?></td></tr>
  <?php endforeach; if (!$daftar): ?><tr><td colspan="7" class="kosong">Tidak ada pesanan pada periode ini.</td></tr><?php endif; ?></tbody></table></div></div>
<details class="cara-hitung"><summary>Cara hitung</summary>
  <p><b>Penjualan bersih</b> = pembayaran lunas − refund retur (yang berstatus Disetujui/Selesai). Pesanan dibatalkan tidak dihitung ke nilai penjualan.</p>
  <p><b>Terjual bersih</b> = terjual − retur disetujui. <b>Omzet</b> = harga × jumlah, sebelum voucher.</p>
</details>
<?php require __DIR__ . '/../layout/footer.php'; ?>
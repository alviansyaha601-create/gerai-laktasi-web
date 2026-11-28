<?php
// Laporan Pengadaan (periode berdasarkan tanggal pengadaan) + klaim supplier terkait.
$base = '../'; $judul = 'Laporan Pengadaan'; $menu_aktif = 'laporan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_umum.php';
[$dari, $sampai] = periode_dari_get();
$P = [':dari' => $dari, ':sampai' => $sampai];
$q = function (string $sql) use ($pdo, $P) { $s = $pdo->prepare($sql); $s->execute($P); return $s; };
$W = 'p.tanggal_pengadaan BETWEEN :dari AND :sampai';
$tot = $q("SELECT COUNT(*) AS n, COALESCE(SUM(total_pengadaan),0) AS nilai FROM pengadaan p WHERE $W")->fetch();
$status = $q("SELECT status_penerimaan, COUNT(*) AS n, SUM(total_pengadaan) AS nilai FROM pengadaan p WHERE $W GROUP BY status_penerimaan ORDER BY n DESC")->fetchAll();
$supplier = $q("SELECT s.supplier_nama, COUNT(*) AS n, SUM(p.total_pengadaan) AS nilai FROM pengadaan p JOIN supplier s ON s.supplier_id = p.supplier_id WHERE $W GROUP BY s.supplier_nama ORDER BY nilai DESC")->fetchAll();
$klaim = $q("SELECT k.status_klaim, COUNT(*) AS n, SUM(k.jumlah_rusak) AS rusak FROM klaim k JOIN detail_pengadaan d ON d.detail_pengadaan_id = k.detail_pengadaan_id
          JOIN pengadaan p ON p.pengadaan_id = d.pengadaan_id WHERE $W GROUP BY k.status_klaim ORDER BY n DESC")->fetchAll();
$daftar = $q("SELECT p.*, s.supplier_nama, f.forwarder_nama FROM pengadaan p JOIN supplier s ON s.supplier_id = p.supplier_id LEFT JOIN forwarder f ON f.forwarder_id = p.forwarder_id
          WHERE $W ORDER BY p.tanggal_pengadaan DESC, p.pengadaan_id DESC")->fetchAll();
$n_klaim = array_sum(array_column($klaim, 'n')); $n_rusak = array_sum(array_column($klaim, 'rusak'));
require __DIR__ . '/../layout/header.php';
judul_halaman('Laporan');
tab_laporan('pengadaan.php', $dari, $sampai);
filter_periode($dari, $sampai, 'Periode berdasarkan tanggal pengadaan.');
$lp = '../pengadaan/index.php' . qs_periode($dari, $sampai);
?>
<div class="card"><h2>Ringkasan Pengadaan</h2>
  <div class="ringkas-bayar" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
    <?php kartu('Jumlah pengadaan', (int)$tot['n'] . ' pengadaan', $lp); ?>
    <?php kartu('Total nilai pengadaan', rupiah($tot['nilai']), $lp); ?>
    <?php kartu('Klaim supplier', $n_klaim . ' klaim', '../klaim/index.php'); ?>
    <?php kartu('Barang rusak diklaim', (int)$n_rusak . ' unit', '../klaim/index.php'); ?>
  </div>
</div>
<div class="grid g2">
  <div class="card"><h2>Per Status Penerimaan</h2>
    <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Status</th><th class="angka">Pengadaan</th><th class="angka">Nilai</th></tr></thead><tbody>
    <?php foreach ($status as $r): ?><tr><td><a href="<?= e($lp . '&status=' . urlencode($r['status_penerimaan'])) ?>"><?= badge($r['status_penerimaan']) ?></a></td><td class="angka"><?= (int)$r['n'] ?></td><td class="angka"><?= rupiah($r['nilai']) ?></td></tr>
    <?php endforeach; if (!$status): ?><tr><td colspan="3" class="kosong">Tidak ada pengadaan.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card"><h2>Per Supplier</h2>
    <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Supplier</th><th class="angka">Pengadaan</th><th class="angka">Nilai</th></tr></thead><tbody>
    <?php foreach ($supplier as $r): ?><tr><td><?= e($r['supplier_nama']) ?></td><td class="angka"><?= (int)$r['n'] ?></td><td class="angka"><?= rupiah($r['nilai']) ?></td></tr>
    <?php endforeach; if (!$supplier): ?><tr><td colspan="3" class="kosong">Tidak ada data.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
<div class="card"><h2>Klaim Supplier dalam Periode</h2>
  <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Status klaim</th><th class="angka">Klaim</th><th class="angka">Unit rusak</th></tr></thead><tbody>
  <?php foreach ($klaim as $r): ?><tr><td><a href="../klaim/index.php?status=<?= urlencode($r['status_klaim']) ?>"><?= badge($r['status_klaim']) ?></a></td><td class="angka"><?= (int)$r['n'] ?></td><td class="angka"><?= (int)$r['rusak'] ?></td></tr>
  <?php endforeach; if (!$klaim): ?><tr><td colspan="3" class="kosong">Tidak ada klaim.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="card"><h2>Pengadaan dalam Periode <small><?= count($daftar) ?> pengadaan</small></h2>
  <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>ID</th><th>Tanggal</th><th>Supplier</th><th>Forwarder</th><th class="angka">Total</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($daftar as $r): ?><tr><td><a href="../pengadaan/detail.php?id=<?= e($r['pengadaan_id']) ?>"><b><?= e($r['pengadaan_id']) ?></b></a></td><td style="white-space:nowrap"><?= e(date('d-m-Y', strtotime($r['tanggal_pengadaan']))) ?></td><td><?= e($r['supplier_nama']) ?></td><td><?= e($r['forwarder_nama'] ?? '-') ?></td><td class="angka"><?= rupiah($r['total_pengadaan']) ?></td><td><?= badge($r['status_penerimaan']) ?></td></tr>
  <?php endforeach; if (!$daftar): ?><tr><td colspan="6" class="kosong">Tidak ada pengadaan pada periode ini.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
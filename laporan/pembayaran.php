<?php
// Laporan Pembayaran: yang sudah terkonfirmasi (menurut tanggal pembayaran) dan tagihan yang masih terbuka (menurut tanggal pesanan).
$base = '../'; $judul = 'Laporan Pembayaran'; $menu_aktif = 'laporan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_umum.php';
[$dari, $sampai] = periode_dari_get();
$P = [':dari' => $dari, ':sampai' => $sampai];
$q = function (string $sql) use ($pdo, $P) { $s = $pdo->prepare($sql); $s->execute($P); return $s; };
$lunas = $q("SELECT ps.pesanan_id, ps.tanggal_pembayaran, ps.metode_pembayaran, ps.jumlah_pembayaran, pl.pelanggan_nama
          FROM pesanan ps JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id
          WHERE ps.status_pembayaran = 'Lunas' AND ps.status_pesanan <> 'Dibatalkan' AND ps.tanggal_pembayaran BETWEEN :dari AND :sampai
          ORDER BY ps.tanggal_pembayaran DESC, ps.pesanan_id DESC")->fetchAll();
$jml_lunas = array_sum(array_map(fn($r) => (float)$r['jumlah_pembayaran'], $lunas));
$metode = $q("SELECT metode_pembayaran, COUNT(*) AS n, SUM(jumlah_pembayaran) AS nilai FROM pesanan ps
          WHERE ps.status_pembayaran = 'Lunas' AND ps.status_pesanan <> 'Dibatalkan' AND ps.tanggal_pembayaran BETWEEN :dari AND :sampai
          GROUP BY metode_pembayaran ORDER BY nilai DESC")->fetchAll();
$terbuka = $q("SELECT ps.pesanan_id, ps.waktu_pesanan, ps.status_pesanan, ps.status_pembayaran, (ps.total_pesanan - ps.potongan_voucher) AS tagihan, pl.pelanggan_nama
          FROM pesanan ps JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id
          WHERE ps.status_pembayaran <> 'Lunas' AND ps.status_pesanan <> 'Dibatalkan' AND ps.total_pesanan - ps.potongan_voucher > 0 AND ps.waktu_pesanan::date BETWEEN :dari AND :sampai
          ORDER BY ps.waktu_pesanan, ps.pesanan_id")->fetchAll();
$jml_terbuka = array_sum(array_map(fn($r) => (float)$r['tagihan'], $terbuka));
$gagal = count(array_filter($terbuka, fn($r) => $r['status_pembayaran'] === 'Gagal'));
require __DIR__ . '/../layout/header.php';
judul_halaman('Laporan');
tab_laporan('pembayaran.php', $dari, $sampai);
filter_periode($dari, $sampai, 'Pembayaran terkonfirmasi dihitung menurut tanggal pembayaran. Tagihan terbuka dihitung menurut tanggal pesanan (pesanan dibatalkan dan tagihan Rp0 tidak dihitung).');
?>
<div class="card"><h2>Ringkasan Pembayaran</h2>
  <div class="ringkas-bayar" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
    <?php kartu('Pembayaran terkonfirmasi', rupiah($jml_lunas)); ?>
    <?php kartu('Pesanan lunas', count($lunas) . ' pesanan'); ?>
    <?php kartu('Tagihan belum lunas', rupiah($jml_terbuka), '../pesanan/index.php' . qs_periode($dari, $sampai, ['bayar' => 'Belum Terkonfirmasi'])); ?>
    <?php kartu('Pesanan belum lunas', count($terbuka) . ' (' . $gagal . ' gagal)'); ?>
  </div>
</div>
<div class="grid g2">
  <div class="card"><h2>Per Metode Pembayaran</h2>
    <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Metode</th><th class="angka">Pesanan</th><th class="angka">Nilai</th></tr></thead><tbody>
    <?php foreach ($metode as $r): ?><tr><td><?= e($r['metode_pembayaran']) ?></td><td class="angka"><?= (int)$r['n'] ?></td><td class="angka"><?= rupiah($r['nilai']) ?></td></tr>
    <?php endforeach; if (!$metode): ?><tr><td colspan="3" class="kosong">Belum ada pembayaran pada periode ini.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card"><h2>Tagihan Belum Lunas <small><?= count($terbuka) ?> pesanan</small></h2>
    <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th class="angka">Tagihan</th><th>Pembayaran</th></tr></thead><tbody>
    <?php foreach ($terbuka as $r): ?><tr><td><a href="../pesanan/detail.php?id=<?= e($r['pesanan_id']) ?>"><b><?= e($r['pesanan_id']) ?></b></a></td><td><?= e($r['pelanggan_nama']) ?></td><td class="angka"><?= rupiah($r['tagihan']) ?></td><td><?= badge($r['status_pembayaran']) ?></td></tr>
    <?php endforeach; if (!$terbuka): ?><tr><td colspan="4" class="kosong">Tidak ada tagihan terbuka.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
<div class="card"><h2>Pembayaran Terkonfirmasi <small><?= count($lunas) ?> pesanan</small></h2>
  <div class="tabel-scroll"><table class="tabel rapat"><thead><tr><th>Tanggal bayar</th><th>Pesanan</th><th>Pelanggan</th><th>Metode</th><th class="angka">Jumlah</th></tr></thead><tbody>
  <?php foreach ($lunas as $r): ?><tr><td style="white-space:nowrap"><?= e(date('d-m-Y', strtotime($r['tanggal_pembayaran']))) ?></td><td><a href="../pesanan/detail.php?id=<?= e($r['pesanan_id']) ?>"><b><?= e($r['pesanan_id']) ?></b></a></td><td><?= e($r['pelanggan_nama']) ?></td><td><?= e($r['metode_pembayaran']) ?></td><td class="angka"><?= rupiah($r['jumlah_pembayaran']) ?></td></tr>
  <?php endforeach; if (!$lunas): ?><tr><td colspan="5" class="kosong">Tidak ada pembayaran terkonfirmasi pada periode ini.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
<?php
// DASHBOARD. Query diambil dari laporan Fase 3 (T1, T2, T3, R1, R2, R4).
$base = ''; $judul = 'Dashboard'; $menu_aktif = 'index.php';
require __DIR__ . '/config/db.php';
require __DIR__ . '/layout/header.php';

// ---- Kartu ringkasan
// Nilai pesanan aktif = tagihan semua pesanan yang tidak batal (termasuk yang belum dibayar).
$total_jual   = $pdo->query("SELECT COALESCE(SUM(total_pesanan - potongan_voucher),0) FROM pesanan WHERE status_pesanan <> 'Dibatalkan'")->fetchColumn();
// Penjualan bersih = pembayaran yang sudah terkonfirmasi Lunas (pesanan tidak batal) dikurangi refund retur yang disetujui/selesai.
$lunas = $pdo->query("SELECT COALESCE(SUM(jumlah_pembayaran),0) FROM pesanan WHERE status_pembayaran = 'Lunas' AND status_pesanan <> 'Dibatalkan'")->fetchColumn();
$refund = $pdo->query("SELECT COALESCE(SUM(r.jumlah_retur * d.harga_satuan),0) FROM retur r
                       JOIN detail_pesanan d ON d.detail_pesanan_id = r.detail_pesanan_id JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id
                       WHERE r.jenis_penyelesaian = 'Refund' AND r.status_retur IN ('Disetujui','Selesai')
                         AND ps.status_pembayaran = 'Lunas' AND ps.status_pesanan <> 'Dibatalkan'")->fetchColumn();
$penjualan_bersih = (float)$lunas - (float)$refund;
$jml_pesanan  = $pdo->query('SELECT COUNT(*) FROM pesanan')->fetchColumn();
$jml_produk   = $pdo->query('SELECT COUNT(*) FROM produk')->fetchColumn();
$jml_pelanggan= $pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();
$nilai_persed = $pdo->query('SELECT COALESCE(SUM(jumlah_stok * harga_beli_terakhir),0) FROM produk')->fetchColumn();          // R1
$total_pengadaan = $pdo->query('SELECT COALESCE(SUM(total_pengadaan),0) FROM pengadaan')->fetchColumn();
// Belum lunas: pesanan aktif (tidak batal) yang masih punya tagihan > 0 dan belum Lunas.
$belum_konfirm = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pembayaran <> 'Lunas' AND status_pesanan <> 'Dibatalkan' AND total_pesanan - potongan_voucher > 0")->fetchColumn();
// Stok: Habis = 0, Menipis = 1-29 (sama dengan halaman Produk).
$stok_tipis_n = $pdo->query('SELECT COUNT(*) FROM produk WHERE jumlah_stok > 0 AND jumlah_stok < 30')->fetchColumn();
$stok_habis_n = $pdo->query('SELECT COUNT(*) FROM produk WHERE jumlah_stok = 0')->fetchColumn();
// Antrean kerja (klik membuka daftar terfilter).
$q_proses  = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Diproses'")->fetchColumn();
$q_kemas   = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Dikemas'")->fetchColumn();
$q_kirim   = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Dikirim'")->fetchColumn();
$q_retur   = $pdo->query("SELECT COUNT(*) FROM retur WHERE status_retur = 'Diajukan'")->fetchColumn();

// ---- Tren penjualan per tanggal pesan (garis)
$tren = $pdo->query("SELECT TO_CHAR(waktu_pesanan,'DD-MM') AS tgl, SUM(total_pesanan - potongan_voucher) AS total
                     FROM pesanan WHERE status_pesanan <> 'Dibatalkan'
                     GROUP BY DATE(waktu_pesanan), TO_CHAR(waktu_pesanan,'DD-MM') ORDER BY DATE(waktu_pesanan)")->fetchAll();

// ---- Status pesanan (donut)
$status = $pdo->query('SELECT status_pesanan, COUNT(*) AS n FROM pesanan GROUP BY status_pesanan ORDER BY n DESC')->fetchAll();

// ---- R4: penjualan per saluran
$per_saluran = $pdo->query("SELECT sl.saluran_nama, COUNT(*) AS jumlah_pesanan, SUM(ps.total_pesanan - ps.potongan_voucher) AS total_penjualan
                            FROM pesanan ps JOIN saluran sl ON sl.saluran_id = ps.saluran_id
                            WHERE ps.status_pesanan <> 'Dibatalkan' GROUP BY sl.saluran_nama ORDER BY total_penjualan DESC")->fetchAll();

// ---- Produk terlaris
// Tanpa pesanan batal, dikurangi retur yang disetujui/selesai, dikelompokkan per SKU (bukan per nama).
$terlaris = $pdo->query("SELECT p.sku, p.produk_nama,
                                SUM(dp.jumlah_barang) - COALESCE(SUM(rt.jumlah_retur) FILTER (WHERE rt.status_retur IN ('Disetujui','Selesai')), 0) AS terjual
                         FROM detail_pesanan dp JOIN pesanan ps ON ps.pesanan_id = dp.pesanan_id AND ps.status_pesanan <> 'Dibatalkan'
                         JOIN produk p ON p.sku = dp.sku LEFT JOIN retur rt ON rt.detail_pesanan_id = dp.detail_pesanan_id
                         GROUP BY p.sku, p.produk_nama HAVING SUM(dp.jumlah_barang) - COALESCE(SUM(rt.jumlah_retur) FILTER (WHERE rt.status_retur IN ('Disetujui','Selesai')), 0) > 0
                         ORDER BY terjual DESC, p.sku LIMIT 5")->fetchAll();

// ---- T2: pesanan terbaru
$terbaru = $pdo->query("SELECT ps.pesanan_id, TO_CHAR(ps.waktu_pesanan,'DD-MM-YYYY HH24:MI') AS waktu, pl.pelanggan_nama, sl.saluran_nama,
                               (ps.total_pesanan - ps.potongan_voucher) AS tagihan,
                               CASE WHEN ps.status_pembayaran = 'Lunas' THEN ps.jumlah_pembayaran ELSE NULL END AS dibayar, ps.status_pesanan, ps.status_pembayaran
                        FROM pesanan ps JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id JOIN saluran sl ON sl.saluran_id = ps.saluran_id
                        ORDER BY ps.waktu_pesanan DESC, ps.pesanan_id DESC LIMIT 6")->fetchAll();

// ---- T1: stok menipis
$stok_tipis = $pdo->query("SELECT sku, produk_nama, jumlah_stok FROM produk WHERE jumlah_stok < 30 ORDER BY jumlah_stok, sku")->fetchAll();   // Habis (0) dan Menipis (1-29)

// ---- T3: pengiriman belum terkirim
$belum_kirim = $pdo->query("SELECT pg.nomor_resi, pg.nama_ekspedisi, pg.status_pengiriman, ps.pesanan_id, pl.pelanggan_nama
                            FROM pengiriman pg JOIN pesanan ps ON ps.pengiriman_id = pg.pengiriman_id JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id
                            WHERE pg.status_pengiriman <> 'Terkirim' ORDER BY pg.pengiriman_id")->fetchAll();

// ---- helper grafik garis (SVG)
function grafik_garis(array $titik): string {
    $w = 640; $h = 230; $kiri = 56; $bawah = 30; $atas = 16; $kanan = 16;
    if (count($titik) < 2) return '<p class="kosong">Data belum cukup untuk grafik.</p>';
    $maks = max(array_map(fn($t) => (float)$t['total'], $titik)); $maks = $maks > 0 ? $maks : 1;
    $n = count($titik); $pw = $w - $kiri - $kanan; $ph = $h - $atas - $bawah; $pts = [];
    foreach ($titik as $i => $t) { $pts[] = [$kiri + $pw * $i / ($n - 1), $atas + $ph - $ph * ((float)$t['total'] / $maks), $t]; }
    $garis = implode(' ', array_map(fn($p) => round($p[0], 1) . ',' . round($p[1], 1), $pts));
    $area  = $kiri . ',' . ($atas + $ph) . ' ' . $garis . ' ' . ($kiri + $pw) . ',' . ($atas + $ph);
    $o = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Tren penjualan"><defs><linearGradient id="gr" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#14b8a6" stop-opacity=".25"/><stop offset="1" stop-color="#14b8a6" stop-opacity="0"/></linearGradient></defs>';
    for ($g = 0; $g <= 4; $g++) {
        $y = $atas + $ph - $ph * $g / 4; $nilai = $maks * $g / 4;
        $o .= '<line x1="' . $kiri . '" x2="' . ($w - $kanan) . '" y1="' . $y . '" y2="' . $y . '" stroke="#e6ebf4"/>';
        $o .= '<text x="' . ($kiri - 8) . '" y="' . ($y + 4) . '" text-anchor="end" font-size="11" fill="#6f7b96">' . ($nilai >= 1000000 ? round($nilai / 1000000, 1) . ' jt' : round($nilai / 1000) . ' rb') . '</text>';
    }
    $o .= '<polygon points="' . $area . '" fill="url(#gr)"/><polyline points="' . $garis . '" fill="none" stroke="#14b8a6" stroke-width="2.5" stroke-linejoin="round"/>';
    foreach ($pts as $p) {
        $o .= '<circle cx="' . round($p[0], 1) . '" cy="' . round($p[1], 1) . '" r="4.5" fill="#fff" stroke="#0f1b3d" stroke-width="2"><title>' . e($p[2]['tgl']) . ': ' . rupiah($p[2]['total']) . '</title></circle>';
        $o .= '<text x="' . round($p[0], 1) . '" y="' . ($h - 8) . '" text-anchor="middle" font-size="11" fill="#6f7b96">' . e($p[2]['tgl']) . '</text>';
    }
    return $o . '</svg>';
}

// ---- helper donut (SVG)
function grafik_donut(array $data, array $warna): string {
    $total = array_sum(array_map(fn($d) => (int)$d['n'], $data)); if ($total === 0) return '';
    $r = 52; $k = 2 * M_PI * $r; $off = 0;
    $o = '<svg width="150" height="150" viewBox="0 0 150 150" role="img" aria-label="Status pesanan"><g transform="rotate(-90 75 75)">';
    foreach ($data as $i => $d) {
        $len = $k * ((int)$d['n'] / $total);
        $o .= '<circle cx="75" cy="75" r="' . $r . '" fill="none" stroke="' . $warna[$i % count($warna)] . '" stroke-width="22" stroke-dasharray="' . round($len, 2) . ' ' . round($k - $len, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '"/>';
        $off += $len;
    }
    return $o . '</g><text x="75" y="72" text-anchor="middle" font-size="22" font-weight="800" fill="#0f1b3d">' . $total . '</text><text x="75" y="90" text-anchor="middle" font-size="11" fill="#6f7b96">pesanan</text></svg>';
}

judul_halaman('Dashboard', '<a class="btn" href="pesanan/create.php">' . ikon('plus', 16) . ' Pesanan Baru</a>');
$warna = ['#0f1b3d', '#1659d6', '#14b8a6', '#f5c518', '#f43f5e'];
?>

<div class="antrean">
  <a class="antrean-item" href="pesanan/index.php?status=Diproses"><b><?= e($q_proses) ?></b><span>Perlu dikemas</span></a>
  <a class="antrean-item" href="pesanan/index.php?status=Dikemas"><b><?= e($q_kemas) ?></b><span>Siap diserahkan ke kurir</span></a>
  <a class="antrean-item" href="pesanan/index.php?status=Dikirim"><b><?= e($q_kirim) ?></b><span>Dalam pengiriman</span></a>
  <a class="antrean-item" href="retur/index.php?status=Diajukan"><b><?= e($q_retur) ?></b><span>Retur perlu diperiksa</span></a>
  <a class="antrean-item" href="pesanan/index.php?bayar=Belum+Terkonfirmasi"><b><?= e($belum_konfirm) ?></b><span>Pembayaran perlu dikonfirmasi</span></a>
</div>

<div class="grid g4">
  <div class="card stat"><div class="tile t-kuning"><?= ikon('uang', 22) ?></div><div><div class="nilai"><?= rupiah($total_jual) ?></div><div class="label">Nilai pesanan aktif · setelah voucher</div></div></div>
  <div class="card stat"><div class="tile t-pink"><?= ikon('pesanan', 22) ?></div><div><div class="nilai"><?= e($jml_pesanan) ?></div><div class="label">Total pesanan · <?= e($belum_konfirm) ?> belum lunas</div></div></div>
  <div class="card stat"><div class="tile t-biru"><?= ikon('produk', 22) ?></div><div><div class="nilai"><?= e($jml_produk) ?></div><div class="label">Produk · <?= e($stok_tipis_n) ?> menipis · <?= e($stok_habis_n) ?> habis</div></div></div>
  <div class="card stat"><div class="tile t-teal"><?= ikon('pelanggan', 22) ?></div><div><div class="nilai"><?= e($jml_pelanggan) ?></div><div class="label">Pelanggan</div></div></div>
</div>

<div class="grid g-utama">
  <div class="card chart"><h2>Tren Penjualan <small>per tanggal pesanan, tanpa pesanan batal</small></h2><?= grafik_garis($tren) ?></div>
  <div class="card"><h2>Status Pesanan</h2>
    <div class="donut-wrap">
      <?= grafik_donut($status, $warna) ?>
      <ul class="legend"><?php foreach ($status as $i => $s): ?><li><i style="background:<?= $warna[$i % count($warna)] ?>"></i><?= e($s['status_pesanan']) ?><b><?= e($s['n']) ?></b></li><?php endforeach; ?></ul>
    </div>
  </div>
</div>

<div class="grid g3">
  <div class="card"><h2>Penjualan per Saluran</h2>
    <?php $mx = 0; foreach ($per_saluran as $r) $mx = max($mx, (float)$r['total_penjualan']); foreach ($per_saluran as $r): $pct = $mx > 0 ? round($r['total_penjualan'] / $mx * 100) : 0; ?>
      <div class="bar-baris"><div class="atas"><span><?= e($r['saluran_nama']) ?> · <?= e($r['jumlah_pesanan']) ?> pesanan</span><b><?= rupiah($r['total_penjualan']) ?></b></div><div class="bar-latar"><div class="bar-isi" style="width:<?= $pct ?>%"></div></div></div>
    <?php endforeach; if (!$per_saluran): ?><p class="kosong">Belum ada penjualan.</p><?php endif; ?>
  </div>
  <div class="card"><h2>Produk Terlaris <small>jumlah terjual</small></h2>
    <?php $mx = 0; foreach ($terlaris as $r) $mx = max($mx, (int)$r['terjual']); foreach ($terlaris as $r): $pct = $mx > 0 ? round($r['terjual'] / $mx * 100) : 0; ?>
      <div class="bar-baris"><div class="atas"><span><?= e($r['produk_nama']) ?></span><b><?= e($r['terjual']) ?></b></div><div class="bar-latar"><div class="bar-isi" style="width:<?= $pct ?>%;background:var(--teal)"></div></div></div>
    <?php endforeach; if (!$terlaris): ?><p class="kosong">Belum ada data.</p><?php endif; ?>
  </div>
  <div class="card"><h2>Ringkasan Keuangan</h2>
    <div class="mini"><div class="tile t-kuning" style="color:#fff;display:flex;align-items:center;justify-content:center"><?= ikon('stok', 20) ?></div><span>Nilai persediaan</span><b><?= rupiah($nilai_persed) ?></b></div>
    <div class="mini"><div class="tile t-biru" style="color:#fff;display:flex;align-items:center;justify-content:center"><?= ikon('pengiriman', 20) ?></div><span>Total pengadaan</span><b><?= rupiah($total_pengadaan) ?></b></div>
    <div class="mini"><div class="tile t-teal" style="color:#fff;display:flex;align-items:center;justify-content:center"><?= ikon('uang', 20) ?></div><span>Penjualan bersih<small style="display:block;font-weight:500;color:var(--lembut);font-size:11.5px">pembayaran lunas − refund retur</small></span><b><?= rupiah($penjualan_bersih) ?></b></div>
  </div>
</div>

<div class="card"><h2>Pesanan Terbaru <a class="btn kecil abu" href="pesanan/index.php">Lihat semua</a></h2>
  <div class="tabel-scroll"><table class="tabel">
    <thead><tr><th>ID</th><th>Waktu</th><th>Pelanggan</th><th>Saluran</th><th class="angka">Tagihan</th><th class="angka">Dibayar</th><th>Pesanan</th><th>Pembayaran</th></tr></thead>
    <tbody>
    <?php foreach ($terbaru as $r): ?>
      <tr><td><b><?= e($r['pesanan_id']) ?></b></td><td><?= e($r['waktu']) ?></td><td><?= e($r['pelanggan_nama']) ?></td><td><?= e($r['saluran_nama']) ?></td>
          <td class="angka"><?= rupiah($r['tagihan']) ?></td><td class="angka"><?= $r['dibayar'] === null ? '-' : rupiah($r['dibayar']) ?></td><td><?= badge($r['status_pesanan']) ?></td><td><?= badge($r['status_pembayaran']) ?></td></tr>
    <?php endforeach; if (!$terbaru): ?><tr><td colspan="8" class="kosong">Belum ada pesanan.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>

<div class="grid g2">
  <div class="card"><h2>Stok Menipis &amp; Habis <small>di bawah 30</small></h2>
    <table class="tabel"><thead><tr><th>SKU</th><th>Produk</th><th class="angka">Stok</th></tr></thead><tbody>
    <?php foreach ($stok_tipis as $r): ?><tr><td><?= e($r['sku']) ?></td><td><?= e($r['produk_nama']) ?></td><td class="angka"><span class="pill <?= (int)$r['jumlah_stok'] === 0 ? 'bad' : 'warn' ?>"><?= (int)$r['jumlah_stok'] === 0 ? 'Habis' : e($r['jumlah_stok']) ?></span></td></tr>
    <?php endforeach; if (!$stok_tipis): ?><tr><td colspan="3" class="kosong">Semua stok aman.</td></tr><?php endif; ?></tbody></table>
  </div>
  <div class="card"><h2>Pengiriman Belum Terkirim</h2>
    <table class="tabel"><thead><tr><th>Resi</th><th>Pesanan</th><th>Pelanggan</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($belum_kirim as $r): ?><tr><td><?= e($r['nomor_resi']) ?></td><td><?= e($r['pesanan_id']) ?></td><td><?= e($r['pelanggan_nama']) ?></td><td><?= badge($r['status_pengiriman']) ?></td></tr>
    <?php endforeach; if (!$belum_kirim): ?><tr><td colspan="4" class="kosong">Semua pengiriman sudah terkirim.</td></tr><?php endif; ?></tbody></table>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
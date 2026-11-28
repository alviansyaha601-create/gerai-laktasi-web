<?php
// Riwayat stok DIHITUNG dari dokumen yang ada (tidak ada tabel riwayat stok di skema).
// Setiap baris: tanggal, sku, produk_nama, jenis, ref (nomor dokumen), url (relatif dari root), delta (+masuk / -keluar, NULL = tidak tercatat).
//   Penjualan  : pesanan tidak batal -> -jumlah_barang (tanggal pesan)
//   Pengadaan  : status Diterima -> +(dipesan - rusak); Diterima Sebagian -> tidak tercatat (jumlah layak tidak disimpan)
//   Retur      : Disetujui/Selesai: +jumlah bila kondisi Baik, -jumlah bila Tukar Barang (barang pengganti)
//   Klaim      : Selesai -> +jumlah_rusak (barang pengganti dari supplier)
function riwayat_stok_sql(): string {
    return "
    SELECT ps.waktu_pesanan::date AS tanggal, d.sku, 'Penjualan' AS jenis, ps.pesanan_id AS ref, 'pesanan/detail.php?id=' || ps.pesanan_id AS url, -d.jumlah_barang AS delta
      FROM detail_pesanan d JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id WHERE ps.status_pesanan <> 'Dibatalkan'
    UNION ALL
    SELECT p.tanggal_pengadaan, d.sku, 'Pengadaan diterima', p.pengadaan_id, 'pengadaan/detail.php?id=' || p.pengadaan_id,
           CASE WHEN p.status_penerimaan = 'Diterima' THEN d.jumlah_barang - COALESCE(k.jumlah_rusak, 0) ELSE NULL END
      FROM detail_pengadaan d JOIN pengadaan p ON p.pengadaan_id = d.pengadaan_id LEFT JOIN klaim k ON k.detail_pengadaan_id = d.detail_pengadaan_id
     WHERE p.status_penerimaan IN ('Diterima', 'Diterima Sebagian')
    UNION ALL
    SELECT r.tanggal_retur, d.sku, 'Retur (barang kembali)', r.retur_id, 'retur/index.php?cari=' || r.retur_id, r.jumlah_retur
      FROM retur r JOIN detail_pesanan d ON d.detail_pesanan_id = r.detail_pesanan_id
     WHERE r.status_retur IN ('Disetujui', 'Selesai') AND r.kondisi_barang = 'Baik'
    UNION ALL
    SELECT r.tanggal_retur, d.sku, 'Retur (tukar barang)', r.retur_id, 'retur/index.php?cari=' || r.retur_id, -r.jumlah_retur
      FROM retur r JOIN detail_pesanan d ON d.detail_pesanan_id = r.detail_pesanan_id
     WHERE r.status_retur IN ('Disetujui', 'Selesai') AND r.jenis_penyelesaian = 'Tukar Barang'
    UNION ALL
    SELECT k.tanggal_klaim, dp.sku, 'Klaim selesai (barang pengganti)', k.klaim_id, 'klaim/index.php?cari=' || k.klaim_id, k.jumlah_rusak
      FROM klaim k JOIN detail_pengadaan dp ON dp.detail_pengadaan_id = k.detail_pengadaan_id WHERE k.status_klaim = 'Selesai'";
}

// Ambil riwayat dalam periode (boleh dibatasi satu SKU / satu jenis). Urut terbaru dulu.
function riwayat_stok(PDO $pdo, string $dari, string $sampai, string $sku = '', string $jenis = ''): array {
    $sql = 'SELECT h.*, pr.produk_nama FROM (' . riwayat_stok_sql() . ') h JOIN produk pr ON pr.sku = h.sku WHERE h.tanggal BETWEEN :dari AND :sampai';
    $par = [':dari' => $dari, ':sampai' => $sampai];
    if ($sku !== '') { $sql .= ' AND h.sku = :sku'; $par[':sku'] = $sku; }
    if ($jenis !== '') { $sql .= ' AND h.jenis LIKE :jenis'; $par[':jenis'] = $jenis . '%'; }
    $st = $pdo->prepare($sql . ' ORDER BY h.tanggal DESC, h.sku, h.ref DESC');
    $st->execute($par);
    return $st->fetchAll();
}

// Ringkasan masuk/keluar per SKU dalam periode (dipakai Laporan Persediaan).
function riwayat_stok_ringkas(PDO $pdo, string $dari, string $sampai): array {
    $st = $pdo->prepare('SELECT h.sku, SUM(h.delta) FILTER (WHERE h.delta > 0) AS masuk, -SUM(h.delta) FILTER (WHERE h.delta < 0) AS keluar,
            COUNT(*) FILTER (WHERE h.delta IS NULL) AS tak_tercatat
        FROM (' . riwayat_stok_sql() . ') h WHERE h.tanggal BETWEEN :dari AND :sampai GROUP BY h.sku');
    $st->execute([':dari' => $dari, ':sampai' => $sampai]);
    return $st->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

// Rentang tanggal dari query string (default: awal tahun ini sampai hari ini). Mengembalikan [dari, sampai].
function periode_dari_get(): array {
    $dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
    if (!tanggal_ok($dari, true)) $dari = date('Y-01-01');
    if (!tanggal_ok($sampai, true)) $sampai = date('Y-m-d');
    if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
    return [$dari, $sampai];
}
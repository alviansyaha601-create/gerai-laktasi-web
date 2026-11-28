<?php
// Aturan bisnis Retur Pelanggan dan Klaim Supplier. Fungsi mengembalikan [bool ok, string pesan].
require_once __DIR__ . '/helpers.php';

const STATUS_RETUR = ['Diajukan', 'Disetujui', 'Ditolak', 'Selesai'];
const KONDISI_RETUR = ['Baik', 'Rusak', 'Cacat'];
const PENYELESAIAN_RETUR = ['Refund', 'Tukar Barang', 'Voucher'];
const STATUS_KLAIM = ['Diajukan', 'Diproses', 'Disetujui', 'Ditolak', 'Selesai'];
// Urutan status klaim yang boleh: tidak ada loncat dan tidak ada mundur.
const ALUR_KLAIM = ['Diajukan' => ['Diproses', 'Ditolak'], 'Diproses' => ['Disetujui', 'Ditolak'], 'Disetujui' => ['Selesai'], 'Ditolak' => [], 'Selesai' => []];

// ---------- RETUR ----------
// Satu item pesanan hanya boleh punya satu retur (UNIQUE detail_pesanan_id). Kondisi diperiksa nanti; sementara 'Baik'.
function retur_ajukan(PDO $pdo, string $detailId, string $tanggal, string $jumlah, string $alasan, string $penyelesaian): array {
    if (!tanggal_ok($tanggal)) return [false, 'Tanggal retur wajib diisi dan tidak boleh di masa depan.'];
    if (!ctype_digit($jumlah) || (int)$jumlah < 1) return [false, 'Jumlah retur harus angka >= 1.'];
    if ($alasan === '') return [false, 'Alasan retur wajib diisi.'];
    if (mb_strlen($alasan) > 100) return [false, 'Alasan maksimal 100 karakter.'];
    if (!in_array($penyelesaian, PENYELESAIAN_RETUR, true)) return [false, 'Pilih jenis penyelesaian.'];
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($detailId, $tanggal, $jumlah, $alasan, $penyelesaian) {
            $q = $pdo->prepare('SELECT d.jumlah_barang, ps.status_pesanan, ps.pesanan_id FROM detail_pesanan d JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id WHERE d.detail_pesanan_id = ? FOR UPDATE OF d');
            $q->execute([$detailId]); $d = $q->fetch();
            if (!$d) return [false, 'Item pesanan tidak ditemukan.'];
            if (!in_array($d['status_pesanan'], ['Dikirim', 'Selesai'], true)) return [false, "Retur hanya untuk pesanan yang sudah dikirim (pesanan {$d['pesanan_id']} berstatus {$d['status_pesanan']})."];
            if ((int)$jumlah > (int)$d['jumlah_barang']) return [false, "Jumlah retur tidak boleh melebihi jumlah barang di pesanan ({$d['jumlah_barang']})."];
            $a = $pdo->prepare('SELECT retur_id FROM retur WHERE detail_pesanan_id = ?'); $a->execute([$detailId]);
            if ($r = $a->fetchColumn()) return [false, "Item ini sudah pernah diretur ($r)."];
            $id = next_id($pdo, 'retur', 'retur_id', 'RT');
            $pdo->prepare("INSERT INTO retur VALUES (?,?,?,?,?,'Diajukan','Baik',?)")->execute([$id, $detailId, $tanggal, $jumlah, $alasan, $penyelesaian]);
            return [true, "Retur $id diajukan. Saat barang datang, buka Retur Pelanggan lalu pilih Terima & Periksa."];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}

function retur_kunci(PDO $pdo, string $id) {
    $q = $pdo->prepare('SELECT r.*, d.sku, d.pesanan_id FROM retur r JOIN detail_pesanan d ON d.detail_pesanan_id = r.detail_pesanan_id WHERE r.retur_id = ? FOR UPDATE OF r');
    $q->execute([$id]); return $q->fetch();
}

// Terima & periksa barang retur (hanya dari status Diajukan, jadi stok maksimal diubah SATU kali).
// Setuju + kondisi Baik: barang kembali ke stok. Setuju + Tukar Barang: barang pengganti keluar dari stok.
function retur_periksa(PDO $pdo, string $id, string $keputusan, string $kondisi, ?string $penyelesaian = null): array {
    if (!in_array($keputusan, ['setuju', 'tolak'], true)) return [false, 'Keputusan tidak valid.'];
    if (!in_array($kondisi, KONDISI_RETUR, true)) return [false, 'Pilih kondisi barang.'];
    if ($penyelesaian !== null && !in_array($penyelesaian, PENYELESAIAN_RETUR, true)) return [false, 'Jenis penyelesaian tidak valid.'];
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id, $keputusan, $kondisi, $penyelesaian) {
            $r = retur_kunci($pdo, $id);
            if (!$r) return [false, 'Retur tidak ditemukan.'];
            if ($r['status_retur'] !== 'Diajukan') return [false, "Retur $id sudah diperiksa (status {$r['status_retur']})."];
            $jenis = $penyelesaian ?? $r['jenis_penyelesaian'];
            if ($keputusan === 'tolak') {
                $pdo->prepare("UPDATE retur SET status_retur = 'Ditolak', kondisi_barang = ? WHERE retur_id = ?")->execute([$kondisi, $id]);
                return [true, "Retur $id ditolak. Stok tidak berubah."];
            }
            $jml = (int)$r['jumlah_retur'];
            $pr = $pdo->prepare('SELECT jumlah_stok, produk_nama FROM produk WHERE sku = ? FOR UPDATE'); $pr->execute([$r['sku']]); $p = $pr->fetch();
            $delta = ($kondisi === 'Baik' ? $jml : 0) - ($jenis === 'Tukar Barang' ? $jml : 0);
            if ((int)$p['jumlah_stok'] + $delta < 0) return [false, "Stok {$p['produk_nama']} ({$p['jumlah_stok']}) tidak cukup untuk barang pengganti."];
            if ($delta !== 0) $pdo->prepare('UPDATE produk SET jumlah_stok = jumlah_stok + ?, tanggal_pembaruan = CURRENT_DATE WHERE sku = ?')->execute([$delta, $r['sku']]);
            $pdo->prepare("UPDATE retur SET status_retur = 'Disetujui', kondisi_barang = ?, jenis_penyelesaian = ? WHERE retur_id = ?")->execute([$kondisi, $jenis, $id]);
            $ket = $delta > 0 ? "stok +$delta" : ($delta < 0 ? 'stok ' . $delta : 'stok tidak berubah');
            return [true, "Retur $id disetujui (kondisi $kondisi, $jenis): $ket."];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}

function retur_selesai(PDO $pdo, string $id): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id) {
            $r = retur_kunci($pdo, $id);
            if (!$r) return [false, 'Retur tidak ditemukan.'];
            if ($r['status_retur'] !== 'Disetujui') return [false, "Hanya retur berstatus Disetujui yang bisa diselesaikan (sekarang {$r['status_retur']})."];
            $pdo->prepare("UPDATE retur SET status_retur = 'Selesai' WHERE retur_id = ?")->execute([$id]);
            return [true, "Retur $id selesai (" . $r['jenis_penyelesaian'] . ' sudah diberikan ke pelanggan).'];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}

// Hapus hanya yang belum berdampak ke stok (Diajukan / Ditolak).
function retur_hapus(PDO $pdo, string $id): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id) {
            $r = retur_kunci($pdo, $id);
            if (!$r) return [false, 'Retur tidak ditemukan.'];
            if (!in_array($r['status_retur'], ['Diajukan', 'Ditolak'], true)) return [false, "Retur $id sudah {$r['status_retur']} dan memengaruhi stok/refund, sehingga tidak bisa dihapus."];
            $pdo->prepare('DELETE FROM retur WHERE retur_id = ?')->execute([$id]);
            return [true, "Retur $id dihapus."];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}

// ---------- KLAIM SUPPLIER ----------
// Barang pengganti dari supplier masuk stok SATU kali, saat Disetujui -> Selesai.
function klaim_ubah_status(PDO $pdo, string $id, string $ke): array {
    if (!in_array($ke, STATUS_KLAIM, true)) return [false, 'Status klaim tidak valid.'];
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id, $ke) {
            $q = $pdo->prepare('SELECT k.*, d.sku FROM klaim k JOIN detail_pengadaan d ON d.detail_pengadaan_id = k.detail_pengadaan_id WHERE k.klaim_id = ? FOR UPDATE OF k');
            $q->execute([$id]); $k = $q->fetch();
            if (!$k) return [false, 'Klaim tidak ditemukan.'];
            if (!in_array($ke, ALUR_KLAIM[$k['status_klaim']], true)) return [false, "Klaim $id berstatus {$k['status_klaim']}; tidak bisa langsung diubah ke $ke."];
            $pdo->prepare('UPDATE klaim SET status_klaim = ? WHERE klaim_id = ?')->execute([$ke, $id]);
            $info = '';
            if ($ke === 'Selesai') {
                $pdo->prepare('UPDATE produk SET jumlah_stok = jumlah_stok + ?, tanggal_pembaruan = CURRENT_DATE WHERE sku = ?')->execute([$k['jumlah_rusak'], $k['sku']]);
                $info = " Barang pengganti diterima: stok {$k['sku']} +{$k['jumlah_rusak']}.";
            }
            return [true, "Klaim $id diubah menjadi $ke." . $info];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}

// Ajukan klaim manual untuk satu item pengadaan yang sudah diterima (satu item hanya satu klaim, UNIQUE detail_pengadaan_id).
function klaim_ajukan(PDO $pdo, string $detailId, string $tanggal, string $jumlah, string $alasan): array {
    if (!tanggal_ok($tanggal)) return [false, 'Tanggal klaim wajib diisi dan tidak boleh di masa depan.'];
    if (!ctype_digit($jumlah) || (int)$jumlah < 1) return [false, 'Jumlah bermasalah harus angka >= 1.'];
    if ($alasan === '') return [false, 'Alasan klaim wajib diisi.'];
    if (mb_strlen($alasan) > 100) return [false, 'Alasan maksimal 100 karakter.'];
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($detailId, $tanggal, $jumlah, $alasan) {
            $q = $pdo->prepare('SELECT d.jumlah_barang, d.pengadaan_id, p.status_penerimaan FROM detail_pengadaan d JOIN pengadaan p ON p.pengadaan_id = d.pengadaan_id WHERE d.detail_pengadaan_id = ? FOR UPDATE OF d');
            $q->execute([$detailId]); $d = $q->fetch();
            if (!$d) return [false, 'Item pengadaan tidak ditemukan.'];
            if (!in_array($d['status_penerimaan'], ['Diterima', 'Diterima Sebagian'], true)) return [false, "Klaim hanya untuk pengadaan yang sudah diterima ({$d['pengadaan_id']} berstatus {$d['status_penerimaan']})."];
            if ((int)$jumlah > (int)$d['jumlah_barang']) return [false, "Jumlah bermasalah tidak boleh melebihi jumlah dipesan ({$d['jumlah_barang']})."];
            $a = $pdo->prepare('SELECT klaim_id FROM klaim WHERE detail_pengadaan_id = ?'); $a->execute([$detailId]);
            if ($k = $a->fetchColumn()) return [false, "Item ini sudah punya klaim ($k)."];
            $id = next_id($pdo, 'klaim', 'klaim_id', 'KL');
            $pdo->prepare("INSERT INTO klaim VALUES (?,?,?,?,?,'Diajukan')")->execute([$id, $detailId, $tanggal, $jumlah, $alasan]);
            return [true, "Klaim $id diajukan. Pantau di Klaim Supplier."];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}
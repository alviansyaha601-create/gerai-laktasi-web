<?php
// Aksi alur pesanan yang dipakai bersama: dropdown di daftar (pesanan/status.php) dan tombol di Detail Pesanan.
// Setiap aksi berjalan dalam transaksi, mengunci baris pesanan (FOR UPDATE), lalu memeriksa ulang status.
// Dengan begitu dua klik/dua staf yang bersamaan tidak bisa mengembalikan stok dua kali atau melompati alur.
// Mengembalikan [berhasil(bool), pesan(string), kode(string)].
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../pesanan/_form.php';
require_once __DIR__ . '/../pengiriman/_form.php';

function pesanan_kunci(PDO $pdo, string $id) {
    $s = $pdo->prepare('SELECT * FROM pesanan WHERE pesanan_id = ? FOR UPDATE'); $s->execute([$id]);
    return $s->fetch();
}

// Pengiriman hanya boleh dipakai pesanan milik pelanggan yang sama (satu kiriman = satu pelanggan).
function pengiriman_cocok(PDO $pdo, string $pgId, string $pelangganId): bool {
    $s = $pdo->prepare('SELECT COUNT(*) FROM pesanan WHERE pengiriman_id = ? AND pelanggan_id <> ?'); $s->execute([$pgId, $pelangganId]);
    return (int)$s->fetchColumn() === 0;
}

function pesanan_ubah_status(PDO $pdo, string $id, string $ke): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id, $ke) {
            $p = pesanan_kunci($pdo, $id);
            if (!$p) return [false, 'Pesanan tidak ditemukan.', ''];
            $skrg = $p['status_pesanan'];
            if ($ke === $skrg) return [false, "Pesanan $id sudah berstatus $ke.", ''];
            if (!in_array($ke, status_boleh($skrg), true))
                return [false, "Status $id tidak bisa diubah dari $skrg ke $ke. Alurnya Diproses, Dikemas, Dikirim, Selesai (batal hanya sebelum dikirim).", ''];
            if ($ke === 'Dikirim') return [false, "Isi data kurir dan nomor resi di Detail Pesanan lewat tombol Serahkan ke Kurir.", 'perlu_kirim'];
            if ($ke === 'Selesai') {
                if ($p['pengiriman_id'] === null) return [false, 'Pesanan tanpa pengiriman diselesaikan lewat tombol Serah Langsung di Detail Pesanan.', 'perlu_detail'];
                $g = $pdo->prepare('SELECT status_pengiriman FROM pengiriman WHERE pengiriman_id = ?'); $g->execute([$p['pengiriman_id']]);
                if ($g->fetchColumn() !== 'Terkirim') return [false, "Pesanan $id belum bisa Selesai: status pengiriman harus Terkirim dulu (ubah di menu Pengiriman).", ''];
            }
            if ($ke === 'Dibatalkan') {
                // Hanya Diproses/Dikemas yang boleh batal, jadi barangnya belum keluar dan stok aman dikembalikan.
                $pdo->prepare('UPDATE produk pr SET jumlah_stok = pr.jumlah_stok + d.jumlah_barang, tanggal_pembaruan = CURRENT_DATE
                               FROM detail_pesanan d WHERE d.sku = pr.sku AND d.pesanan_id = ?')->execute([$id]);
            }
            $pdo->prepare('UPDATE pesanan SET status_pesanan = ? WHERE pesanan_id = ?')->execute([$ke, $id]);
            return [true, "Status pesanan $id diubah menjadi $ke." . ($ke === 'Dibatalkan' ? ' Stok produk dikembalikan.' : ''), ''];
        });
    } catch (PDOException $e) { return [false, db_error_message($e), '']; }
}

// Pembayaran selain Lunas (Lunas hanya lewat pesanan_konfirmasi_bayar agar nominal, metode, tanggal terisi).
function pesanan_status_bayar(PDO $pdo, string $id, string $ke): array {
    if (!in_array($ke, ['Belum Terkonfirmasi', 'Gagal'], true)) return [false, 'Status pembayaran tidak valid.', ''];
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id, $ke) {
            $p = pesanan_kunci($pdo, $id);
            if (!$p) return [false, 'Pesanan tidak ditemukan.', ''];
            if ($p['status_pesanan'] === 'Dibatalkan') return [false, "Pesanan $id sudah dibatalkan, status pembayarannya tidak diubah.", ''];
            if ($p['status_pembayaran'] === $ke) return [false, "Pembayaran $id sudah berstatus $ke.", ''];
            // Nominal terkonfirmasi dikosongkan karena pembayaran tidak lagi terkonfirmasi.
            $pdo->prepare('UPDATE pesanan SET status_pembayaran = ?, jumlah_pembayaran = NULL WHERE pesanan_id = ?')->execute([$ke, $id]);
            return [true, "Status pembayaran $id diubah menjadi $ke.", ''];
        });
    } catch (PDOException $e) { return [false, db_error_message($e), '']; }
}

// Konfirmasi pembayaran: nominal aktual harus sama dengan tagihan (aturan CHECK di tabel pesanan).
function pesanan_konfirmasi_bayar(PDO $pdo, string $id, string $nominal, string $metode, string $tanggal): array {
    if (!ctype_digit($nominal)) return [false, 'Nominal harus angka bulat.', ''];
    if (!in_array($metode, METODE_BAYAR, true)) return [false, 'Pilih metode pembayaran.', ''];
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal) return [false, 'Tanggal pembayaran tidak valid.', ''];
    if ($tanggal > date('Y-m-d')) return [false, 'Tanggal pembayaran tidak boleh di masa depan.', ''];
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id, $nominal, $metode, $tanggal) {
            $p = pesanan_kunci($pdo, $id);
            if (!$p) return [false, 'Pesanan tidak ditemukan.', ''];
            if ($p['status_pesanan'] === 'Dibatalkan') return [false, 'Pesanan sudah dibatalkan, tidak bisa dikonfirmasi pembayarannya.', ''];
            if ($p['status_pembayaran'] === 'Lunas') return [false, 'Pembayaran pesanan ini sudah terkonfirmasi Lunas.', ''];
            $tagihan = tagihan($p);
            if ((int)$nominal !== $tagihan) return [false, 'Nominal harus sama dengan tagihan ' . rupiah($tagihan) . '. Pembayaran sebagian belum didukung.', ''];
            $pdo->prepare("UPDATE pesanan SET status_pembayaran = 'Lunas', jumlah_pembayaran = ?, metode_pembayaran = ?, tanggal_pembayaran = ? WHERE pesanan_id = ?")
                ->execute([$tagihan, $metode, $tanggal, $id]);
            return [true, "Pembayaran $id terkonfirmasi Lunas sebesar " . rupiah($tagihan) . '.', ''];
        });
    } catch (PDOException $e) { return [false, db_error_message($e), '']; }
}

// Serahkan ke kurir: buat pengiriman baru (atau pakai yang sudah ada) dan ubah status pesanan menjadi Dikirim sekaligus.
function pesanan_serahkan_kurir(PDO $pdo, string $id, array $in): array {
    $pakai = trim($in['pengiriman_pilih'] ?? '');
    if ($pakai === '') {
        $v = ['nomor_resi' => trim($in['nomor_resi'] ?? ''), 'nama_ekspedisi' => trim($in['nama_ekspedisi'] ?? ''),
              'tanggal_kirim' => trim($in['tanggal_kirim'] ?? ''), 'status_pengiriman' => 'Dalam Perjalanan'];
        $err = validasi_pengiriman($v);
        if ($err) return [false, implode(' ', $err), ''];
    }
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id, $pakai, &$v) {
            $p = pesanan_kunci($pdo, $id);
            if (!$p) return [false, 'Pesanan tidak ditemukan.', ''];
            if ($p['status_pesanan'] !== 'Dikemas') return [false, "Pesanan $id harus berstatus Dikemas sebelum diserahkan ke kurir (sekarang {$p['status_pesanan']}).", ''];
            if ($p['pengiriman_id'] !== null) return [false, "Pesanan $id sudah punya pengiriman.", ''];
            if ($pakai !== '') {
                $c = $pdo->prepare('SELECT 1 FROM pengiriman WHERE pengiriman_id = ?'); $c->execute([$pakai]);
                if (!$c->fetchColumn()) return [false, 'Pengiriman yang dipilih tidak ditemukan.', ''];
                if (!pengiriman_cocok($pdo, $pakai, $p['pelanggan_id'])) return [false, 'Pengiriman itu sudah dipakai pesanan pelanggan lain. Satu kiriman hanya untuk satu pelanggan.', ''];
                $pgId = $pakai;
            } else {
                $pgId = next_id($pdo, 'pengiriman', 'pengiriman_id', 'PG');
                $pdo->prepare('INSERT INTO pengiriman (pengiriman_id, nomor_resi, nama_ekspedisi, tanggal_kirim, status_pengiriman) VALUES (?,?,?,?,?)')
                    ->execute([$pgId, $v['nomor_resi'], $v['nama_ekspedisi'], $v['tanggal_kirim'], $v['status_pengiriman']]);
            }
            $pdo->prepare("UPDATE pesanan SET pengiriman_id = ?, status_pesanan = 'Dikirim' WHERE pesanan_id = ?")->execute([$pgId, $id]);
            return [true, "Pesanan $id diserahkan ke kurir (pengiriman $pgId) dan berstatus Dikirim.", ''];
        });
    } catch (PDOException $e) { return [false, db_error_message($e), '']; }
}

// Serah langsung (ambil sendiri): pesanan Dikemas tanpa pengiriman langsung Selesai.
function pesanan_serah_langsung(PDO $pdo, string $id): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id) {
            $p = pesanan_kunci($pdo, $id);
            if (!$p) return [false, 'Pesanan tidak ditemukan.', ''];
            if ($p['status_pesanan'] !== 'Dikemas') return [false, "Serah langsung hanya untuk pesanan berstatus Dikemas (sekarang {$p['status_pesanan']}).", ''];
            if ($p['pengiriman_id'] !== null) return [false, 'Pesanan ini sudah punya pengiriman, selesaikan lewat status pengiriman.', ''];
            $pdo->prepare("UPDATE pesanan SET status_pesanan = 'Selesai' WHERE pesanan_id = ?")->execute([$id]);
            return [true, "Pesanan $id diserahkan langsung ke pelanggan dan berstatus Selesai.", ''];
        });
    } catch (PDOException $e) { return [false, db_error_message($e), '']; }
}

// Konfirmasi paket diterima pelanggan dari Detail Pesanan: pengiriman Terkirim + pesanan Selesai dalam satu transaksi.
function pesanan_terima(PDO $pdo, string $id): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id) {
            $p = pesanan_kunci($pdo, $id);
            if (!$p) return [false, 'Pesanan tidak ditemukan.', ''];
            if ($p['status_pesanan'] !== 'Dikirim') return [false, "Pesanan $id berstatus {$p['status_pesanan']}; konfirmasi diterima hanya untuk pesanan yang sedang Dikirim.", ''];
            if ($p['pengiriman_id'] === null) return [false, "Pesanan $id tidak punya data pengiriman.", ''];
            $g = $pdo->prepare('SELECT status_pengiriman FROM pengiriman WHERE pengiriman_id = ? FOR UPDATE'); $g->execute([$p['pengiriman_id']]);
            $sp = $g->fetchColumn();
            if ($sp === 'Gagal') return [false, 'Pengiriman berstatus Gagal. Kirim ulang dulu lewat menu Pengiriman.', ''];
            if ($sp !== 'Terkirim') $pdo->prepare("UPDATE pengiriman SET status_pengiriman = 'Terkirim' WHERE pengiriman_id = ?")->execute([$p['pengiriman_id']]);
            $pdo->prepare("UPDATE pesanan SET status_pesanan = 'Selesai' WHERE pesanan_id = ?")->execute([$id]);
            return [true, "Pesanan $id selesai: pengiriman {$p['pengiriman_id']} ditandai Terkirim.", ''];
        });
    } catch (PDOException $e) { return [false, db_error_message($e), '']; }
}
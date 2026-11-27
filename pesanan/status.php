<?php
// Ubah status pesanan atau status pembayaran langsung dari dropdown di daftar pesanan.
// Aturan sama dengan edit.php: alur status maju satu langkah, Dikirim/Selesai wajib punya pengiriman,
// Dibatalkan mengembalikan stok, Lunas wajib punya tanggal dan metode pembayaran (CHECK di database).
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? ''; $jenis = $_POST['jenis'] ?? ''; $nilai = $_POST['nilai'] ?? '';
$st = $pdo->prepare('SELECT * FROM pesanan WHERE pesanan_id = ?'); $st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('index.php'); }
try {
    if ($jenis === 'pesanan') {
        if ($nilai === $p['status_pesanan']) redirect('index.php');
        if (!in_array($nilai, status_boleh($p['status_pesanan']), true)) { flash('err', "Status $id tidak boleh diubah ke $nilai. Alurnya Diproses, Dikemas, Dikirim, Selesai."); redirect('index.php'); }
        if (in_array($nilai, ['Dikirim', 'Selesai'], true) && $p['pengiriman_id'] === null) { flash('err', "Pesanan $id belum punya pengiriman. Pilih pengiriman (nomor resi) dulu lewat tombol Edit."); redirect('index.php'); }
        $pdo->beginTransaction();
        if ($nilai === 'Dibatalkan') {
            $pdo->prepare('UPDATE produk pr SET jumlah_stok = pr.jumlah_stok + d.jumlah_barang, tanggal_pembaruan = CURRENT_DATE
                           FROM detail_pesanan d WHERE d.sku = pr.sku AND d.pesanan_id = ?')->execute([$id]);
        }
        $pdo->prepare('UPDATE pesanan SET status_pesanan = ? WHERE pesanan_id = ?')->execute([$nilai, $id]);
        $pdo->commit();
        flash('ok', "Status pesanan $id diubah menjadi $nilai." . ($nilai === 'Dibatalkan' ? ' Stok produk dikembalikan.' : ''));
    } elseif ($jenis === 'bayar') {
        if (!in_array($nilai, STATUS_BAYAR, true)) { flash('err', 'Status pembayaran tidak valid.'); redirect('index.php'); }
        if ($nilai === 'Lunas') {
            if ($p['metode_pembayaran'] === null) { flash('err', "Pesanan $id belum punya metode pembayaran. Isi metode pembayaran dulu lewat tombol Edit."); redirect('index.php'); }
            $jumlah = (int)$p['total_pesanan'] - (int)$p['potongan_voucher'];
            $pdo->prepare('UPDATE pesanan SET status_pembayaran = ?, tanggal_pembayaran = COALESCE(tanggal_pembayaran, CURRENT_DATE), jumlah_pembayaran = ? WHERE pesanan_id = ?')->execute([$nilai, $jumlah, $id]);
        } else {
            $pdo->prepare('UPDATE pesanan SET status_pembayaran = ? WHERE pesanan_id = ?')->execute([$nilai, $id]);
        }
        flash('ok', "Status pembayaran $id diubah menjadi $nilai.");
    } else { flash('err', 'Permintaan tidak valid.'); }
} catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('err', db_error_message($e)); }
redirect('index.php');
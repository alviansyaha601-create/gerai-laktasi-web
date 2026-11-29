<?php
// Hapus pesanan. detail_pesanan ikut terhapus (ON DELETE CASCADE).
// Hanya pesanan Diproses/Dikemas/Dibatalkan yang boleh dihapus. Pesanan Dikirim/Selesai ditolak (barang sudah keluar,
// riwayat penjualan harus tetap ada); pengembalian barang dicatat lewat Retur Pelanggan.
// Stok dikembalikan bila status Diproses/Dikemas; pesanan Dibatalkan stoknya sudah dikembalikan.
// Jika salah satu item sudah punya retur, FK menolak dan semuanya di-rollback.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? '';
try {
    $msg = dalam_transaksi($pdo, function (PDO $pdo) use ($id) {
        $s = $pdo->prepare('SELECT status_pesanan FROM pesanan WHERE pesanan_id = ? FOR UPDATE'); $s->execute([$id]); $status = $s->fetchColumn();
        if ($status === false) throw new RuntimeException('Pesanan tidak ditemukan.');
        if (in_array($status, ['Dikirim', 'Selesai'], true)) throw new RuntimeException("Pesanan berstatus $status tidak bisa dihapus agar riwayat penjualan dan stok tetap bisa ditelusuri. Jika pelanggan mengembalikan barang, catat lewat Retur Pelanggan.");
        $balik = in_array($status, ['Diproses', 'Dikemas'], true);
        if ($balik) {
            $pdo->prepare('UPDATE produk pr SET jumlah_stok = pr.jumlah_stok + d.jumlah_barang, tanggal_pembaruan = CURRENT_DATE
                           FROM detail_pesanan d WHERE d.sku = pr.sku AND d.pesanan_id = ?')->execute([$id]);
        }
        $pdo->prepare('DELETE FROM pesanan WHERE pesanan_id = ?')->execute([$id]);
        return "Pesanan $id dihapus" . ($balik ? ', stok produk dikembalikan.' : '.');
    });
    flash('ok', $msg);
} catch (PDOException $e) {
    flash('err', $e->getCode() === '23503' ? 'Pesanan tidak bisa dihapus karena salah satu itemnya sudah punya data retur.' : db_error_message($e));
} catch (RuntimeException $e) { flash('err', $e->getMessage()); }
redirect('index.php');
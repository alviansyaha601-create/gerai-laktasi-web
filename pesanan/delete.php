<?php
// Hapus pesanan. detail_pesanan ikut terhapus (ON DELETE CASCADE).
// Stok dikembalikan kecuali pesanan sudah Dibatalkan (stok sudah dikembalikan saat dibatalkan).
// Jika salah satu item sudah punya retur, FK menolak dan semuanya di-rollback.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? '';
try {
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT status_pesanan FROM pesanan WHERE pesanan_id = ? FOR UPDATE'); $s->execute([$id]); $status = $s->fetchColumn();
    if ($status === false) throw new RuntimeException('Pesanan tidak ditemukan.');
    if ($status !== 'Dibatalkan') {
        $pdo->prepare('UPDATE produk pr SET jumlah_stok = pr.jumlah_stok + d.jumlah_barang, tanggal_pembaruan = CURRENT_DATE
                       FROM detail_pesanan d WHERE d.sku = pr.sku AND d.pesanan_id = ?')->execute([$id]);
    }
    $pdo->prepare('DELETE FROM pesanan WHERE pesanan_id = ?')->execute([$id]);
    $pdo->commit();
    flash('ok', "Pesanan $id dihapus" . ($status !== 'Dibatalkan' ? ', stok produk dikembalikan.' : '.'));
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('err', $e->getCode() === '23503' ? 'Pesanan tidak bisa dihapus karena salah satu itemnya sudah punya data retur.' : db_error_message($e));
} catch (RuntimeException $e) { $pdo->rollBack(); flash('err', $e->getMessage()); }
redirect('index.php');
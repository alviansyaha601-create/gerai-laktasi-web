<?php
// Hapus pengiriman. Ditolak bila masih dipakai pesanan yang sedang/sudah dikirim, supaya status pesanan
// tidak menggantung (Dikirim/Selesai tanpa data pengiriman). Pesanan lain hanya dilepas tautannya (ON DELETE SET NULL).
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? '';
try {
    $pdo->beginTransaction();
    $q = $pdo->prepare("SELECT pesanan_id FROM pesanan WHERE pengiriman_id = ? AND status_pesanan IN ('Dikirim','Selesai') ORDER BY pesanan_id FOR UPDATE");
    $q->execute([$id]); $terpakai = $q->fetchAll(PDO::FETCH_COLUMN);
    if ($terpakai) {
        $pdo->rollBack();
        flash('err', 'Pengiriman ' . $id . ' tidak bisa dihapus karena dipakai pesanan ' . implode(', ', $terpakai) . ' yang sudah dikirim atau selesai.');
    } else {
        $pdo->prepare('DELETE FROM pengiriman WHERE pengiriman_id = ?')->execute([$id]);
        $pdo->commit();
        flash('ok', "Pengiriman $id dihapus.");
    }
} catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('err', db_error_message($e)); }
redirect('index.php');
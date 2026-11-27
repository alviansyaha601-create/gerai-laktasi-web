<?php
// Ubah status pengiriman dari dropdown di daftar (tanpa halaman edit).
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? ''; $status = $_POST['status'] ?? '';
if (!in_array($status, STATUS_KIRIM, true)) { flash('err', 'Status pengiriman tidak valid.'); redirect('index.php'); }
try {
    $st = $pdo->prepare('UPDATE pengiriman SET status_pengiriman = ? WHERE pengiriman_id = ?');
    $st->execute([$status, $id]);
    flash($st->rowCount() ? 'ok' : 'err', $st->rowCount() ? "Status pengiriman $id diubah menjadi $status." : 'Pengiriman tidak ditemukan.');
} catch (PDOException $e) { flash('err', db_error_message($e)); }
redirect('index.php');
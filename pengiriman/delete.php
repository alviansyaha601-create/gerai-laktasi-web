<?php
// pesanan.pengiriman_id = ON DELETE SET NULL, jadi pesanan terkait tidak ikut terhapus.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
try {
    $pdo->prepare('DELETE FROM pengiriman WHERE pengiriman_id = ?')->execute([$_POST['id'] ?? '']);
    flash('ok', 'Pengiriman dihapus. Pesanan terkait kini belum punya pengiriman.');
} catch (PDOException $e) { flash('err', db_error_message($e)); }
redirect('index.php');
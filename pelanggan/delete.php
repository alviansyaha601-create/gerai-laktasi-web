<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
try {
    $pdo->prepare('DELETE FROM pelanggan WHERE pelanggan_id = ?')->execute([$_POST['id'] ?? '']);
    flash('ok', 'Pelanggan dihapus.');
} catch (PDOException $e) {
    flash('err', db_error_message($e)); // contoh: pelanggan masih punya pesanan -> FK menolak
}
redirect('index.php');
<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? '';
try {
    $pdo->prepare('DELETE FROM supplier WHERE supplier_id = ?')->execute([$id]);   // dalam_negeri/luar_negeri ikut terhapus (CASCADE)
    flash('ok', 'Supplier dihapus.');
} catch (PDOException $e) {
    flash('err', $e->getCode() === '23503' ? 'Supplier tidak bisa dihapus karena sudah dipakai di pengadaan.' : db_error_message($e));
}
redirect('index.php');
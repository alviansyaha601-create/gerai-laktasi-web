<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? '';
try {
    $pdo->prepare('DELETE FROM produk WHERE sku = ?')->execute([$id]);
    foreach (glob(__DIR__ . '/../uploads/produk/' . strtolower($id) . '.*') ?: [] as $f) unlink($f);
    flash('ok', 'Produk dihapus.');
} catch (PDOException $e) {
    flash('err', $e->getCode() === '23503' ? 'Produk tidak bisa dihapus karena sudah dipakai di pesanan atau pengadaan.' : db_error_message($e));
}
redirect('index.php');
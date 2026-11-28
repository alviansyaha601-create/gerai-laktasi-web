<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? '';
try {
    $pdo->prepare('DELETE FROM forwarder WHERE forwarder_id = ?')->execute([$id]);
    flash('ok', 'Forwarder dihapus.');
} catch (PDOException $e) {
    flash('err', $e->getCode() === '23503' ? 'Forwarder tidak bisa dihapus karena sudah dipakai di pengadaan.' : db_error_message($e));
}
redirect('index.php');
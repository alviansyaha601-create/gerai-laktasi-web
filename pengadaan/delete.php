<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/pengadaan_aksi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
[$ok, $msg] = pengadaan_hapus($pdo, $_POST['id'] ?? '');
flash($ok ? 'ok' : 'err', $msg);
redirect('index.php');
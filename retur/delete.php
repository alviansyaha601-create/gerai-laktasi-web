<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_form.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
[$ok, $msg] = retur_hapus($pdo, $_POST['id'] ?? '');
flash($ok ? 'ok' : 'err', $msg);
redirect('index.php');
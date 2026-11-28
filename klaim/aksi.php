<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_form.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
[$ok, $msg] = klaim_ubah_status($pdo, $_POST['id'] ?? '', $_POST['ke'] ?? '');
flash($ok ? 'ok' : 'err', $msg);
redirect('index.php');
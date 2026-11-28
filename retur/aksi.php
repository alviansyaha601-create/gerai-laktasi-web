<?php
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_form.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? ''; $aksi = $_POST['aksi'] ?? '';
if ($aksi === 'setuju' || $aksi === 'tolak') [$ok, $msg] = retur_periksa($pdo, $id, $aksi, $_POST['kondisi'] ?? '', $_POST['penyelesaian'] ?? null);
elseif ($aksi === 'selesai') [$ok, $msg] = retur_selesai($pdo, $id);
else { $ok = false; $msg = 'Aksi tidak dikenal.'; }
flash($ok ? 'ok' : 'err', $msg);
redirect('index.php');
<?php
// Tombol di Detail Pengadaan: kirim (tandai Dalam Pengiriman) dan terima (catat penerimaan satu kali).
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/pengadaan_aksi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? ''; $aksi = $_POST['aksi'] ?? '';
if ($aksi === 'kirim') [$ok, $msg] = pengadaan_kirim($pdo, $id);
elseif ($aksi === 'terima') {
    $in = [];
    foreach (($_POST['layak'] ?? []) as $did => $v) {
        $r = $_POST['rusak'][$did] ?? '0';
        $v = trim((string)$v); $r = trim((string)$r);
        if (($v !== '' && !ctype_digit($v)) || ($r !== '' && !ctype_digit($r))) { flash('err', 'Jumlah diterima harus berupa angka bulat >= 0.'); redirect("detail.php?id=$id"); }
        $in[$did] = ['layak' => (int)$v, 'rusak' => (int)$r, 'alasan' => (string)($_POST['alasan'][$did] ?? '')];
    }
    [$ok, $msg] = pengadaan_terima($pdo, $id, $in);
} else { $ok = false; $msg = 'Aksi tidak dikenal.'; }
flash($ok ? 'ok' : 'err', $msg);
redirect("detail.php?id=$id");
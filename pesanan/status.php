<?php
// Dropdown status di daftar pesanan. Semua aturan ada di includes/pesanan_aksi.php.
// Langkah yang butuh data tambahan (Dikirim, Lunas) diarahkan ke Detail Pesanan.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/pesanan_aksi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? ''; $jenis = $_POST['jenis'] ?? ''; $nilai = $_POST['nilai'] ?? '';
if ($jenis === 'pesanan') {
    [$ok, $msg, $kode] = pesanan_ubah_status($pdo, $id, $nilai);
    if ($kode === 'perlu_kirim' || $kode === 'perlu_detail') { flash('err', $msg); redirect("detail.php?id=" . urlencode($id) . "#aksi"); }
} elseif ($jenis === 'bayar') {
    if ($nilai === 'Lunas') { flash('err', 'Untuk Lunas, isi nominal, metode, dan tanggal lewat Konfirmasi Pembayaran di Detail Pesanan.'); redirect("detail.php?id=" . urlencode($id) . "#bayar"); }
    [$ok, $msg] = pesanan_status_bayar($pdo, $id, $nilai);
} else { $ok = false; $msg = 'Permintaan tidak valid.'; }
flash($ok ? 'ok' : 'err', $msg);
redirect('index.php');
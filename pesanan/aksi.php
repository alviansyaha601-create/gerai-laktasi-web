<?php
// Tombol-tombol di Detail Pesanan: tandai dikemas, batalkan, tandai selesai, konfirmasi pembayaran,
// serahkan ke kurir, serah langsung. Semuanya memakai fungsi di includes/pesanan_aksi.php.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/pesanan_aksi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? ''; $aksi = $_POST['aksi'] ?? '';
switch ($aksi) {
    case 'dikemas':   $r = pesanan_ubah_status($pdo, $id, 'Dikemas'); break;
    case 'batal':     $r = pesanan_ubah_status($pdo, $id, 'Dibatalkan'); break;
    case 'selesai':   $r = pesanan_ubah_status($pdo, $id, 'Selesai'); break;
    case 'bayar':     $r = pesanan_konfirmasi_bayar($pdo, $id, trim($_POST['nominal'] ?? ''), trim($_POST['metode'] ?? ''), trim($_POST['tanggal'] ?? '')); break;
    case 'gagal':     $r = pesanan_status_bayar($pdo, $id, 'Gagal'); break;
    case 'kirim':     $r = pesanan_serahkan_kurir($pdo, $id, $_POST); break;
    case 'serah':     $r = pesanan_serah_langsung($pdo, $id); break;
    case 'terima':    $r = pesanan_terima($pdo, $id); break;
    default:          $r = [false, 'Aksi tidak dikenal.', ''];
}
if ($aksi === 'bayar') {   // gagal validasi: simpan isian supaya form tidak kembali ke nilai awal
    if ($r[0]) unset($_SESSION['bayar_old'][$id]);
    else $_SESSION['bayar_old'][$id] = ['nominal' => trim($_POST['nominal'] ?? ''), 'metode' => trim($_POST['metode'] ?? ''), 'tanggal' => trim($_POST['tanggal'] ?? '')];
}
flash($r[0] ? 'ok' : 'err', $r[1]);
redirect('detail.php?id=' . urlencode($id));
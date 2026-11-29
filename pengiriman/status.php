<?php
// Ubah status pengiriman dari dropdown di daftar. Hanya maju (lihat ALUR_KIRIM). Opsional: selesaikan pesanan terkait.
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/pesanan_aksi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
$id = $_POST['id'] ?? ''; $status = $_POST['status'] ?? ''; $selesaikan = ($_POST['selesaikan'] ?? '') === '1';
if (!in_array($status, STATUS_KIRIM, true)) { flash('err', 'Status pengiriman tidak valid.'); redirect('index.php'); }
try {
    [$ok, $msg] = dalam_transaksi($pdo, function (PDO $pdo) use ($id, $status) {
        $q = $pdo->prepare('SELECT status_pengiriman FROM pengiriman WHERE pengiriman_id = ? FOR UPDATE'); $q->execute([$id]);
        $skrg = $q->fetchColumn();
        if ($skrg === false) return [false, 'Pengiriman tidak ditemukan.'];
        if ($skrg === $status) return [false, "Pengiriman $id sudah berstatus $status."];
        if (!in_array($status, ALUR_KIRIM[$skrg], true)) return [false, "Status pengiriman $id tidak bisa mundur atau melompat dari $skrg ke $status."];
        $pdo->prepare('UPDATE pengiriman SET status_pengiriman = ? WHERE pengiriman_id = ?')->execute([$status, $id]);
        return [true, "Status pengiriman $id diubah menjadi $status."];
    });
} catch (PDOException $e) { [$ok, $msg] = [false, db_error_message($e)]; }
if ($ok && $status === 'Terkirim' && $selesaikan) {   // pesanan Dikirim yang memakai resi ini ikut Selesai
    $q = $pdo->prepare("SELECT pesanan_id FROM pesanan WHERE pengiriman_id = ? AND status_pesanan = 'Dikirim' ORDER BY pesanan_id"); $q->execute([$id]);
    $selesai = [];
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $ps) { [$o2] = pesanan_ubah_status($pdo, $ps, 'Selesai'); if ($o2) $selesai[] = $ps; }
    $msg .= $selesai ? ' Pesanan ' . implode(', ', $selesai) . ' ditandai Selesai.' : ' Tidak ada pesanan berstatus Dikirim yang perlu diselesaikan.';
}
flash($ok ? 'ok' : 'err', $msg);
redirect('index.php');
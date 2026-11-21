<?php
$base = '../'; $judul = 'Ubah Pengiriman'; $menu_aktif = 'pengiriman/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM pengiriman WHERE pengiriman_id = ?'); $st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pengiriman tidak ditemukan.'); redirect('index.php'); }
$v = ['nomor_resi' => $p['nomor_resi'], 'nama_ekspedisi' => $p['nama_ekspedisi'], 'tanggal_kirim' => $p['tanggal_kirim'], 'status_pengiriman' => $p['status_pengiriman']]; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $err = validasi_pengiriman($v);
    if (!$err) {
        try {
            $pdo->prepare('UPDATE pengiriman SET nomor_resi=?, nama_ekspedisi=?, tanggal_kirim=?, status_pengiriman=? WHERE pengiriman_id=?')
                ->execute([$v['nomor_resi'], $v['nama_ekspedisi'], $v['tanggal_kirim'], $v['status_pengiriman'], $id]);
            flash('ok', "Pengiriman $id diperbarui."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = $e->getCode() === '23505' ? 'Nomor resi sudah dipakai pengiriman lain.' : db_error_message($e); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Ubah Pengiriman ' . $id);
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_pengiriman($v, $err, 'Perbarui');
require __DIR__ . '/../layout/footer.php';
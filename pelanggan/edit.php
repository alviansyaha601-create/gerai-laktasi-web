<?php
$base = '../'; $judul = 'Ubah Pelanggan'; $menu_aktif = 'pelanggan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM pelanggan WHERE pelanggan_id = ?'); $st->execute([$id]);
$v = $st->fetch();
if (!$v) { flash('err', 'Pelanggan tidak ditemukan.'); redirect('index.php'); }
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['pelanggan_nama', 'pelanggan_nomor_hp', 'pelanggan_alamat'] as $k) $v[$k] = trim($_POST[$k] ?? '');
    $err = validasi_pelanggan($v);
    if (!$err) {
        try {
            $pdo->prepare('UPDATE pelanggan SET pelanggan_nama=?, pelanggan_nomor_hp=?, pelanggan_alamat=? WHERE pelanggan_id=?')
                ->execute([$v['pelanggan_nama'], $v['pelanggan_nomor_hp'], $v['pelanggan_alamat'], $id]);
            flash('ok', "Pelanggan $id berhasil diperbarui."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = db_error_message($e); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Ubah Pelanggan ' . $id);
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_pelanggan($v, $err, 'Perbarui');
require __DIR__ . '/../layout/footer.php';
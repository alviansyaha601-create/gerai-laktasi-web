<?php
$base = '../'; $judul = 'Tambah Pelanggan'; $menu_aktif = 'pelanggan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$v = ['pelanggan_nama' => '', 'pelanggan_nomor_hp' => '', 'pelanggan_alamat' => '']; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $err = validasi_pelanggan($v);
    if (!$err) {
        try {
            $id = next_id($pdo, 'pelanggan', 'pelanggan_id', 'PL');
            $pdo->prepare('INSERT INTO pelanggan VALUES (?,?,?,?)')->execute([$id, $v['pelanggan_nama'], $v['pelanggan_nomor_hp'], $v['pelanggan_alamat']]);
            flash('ok', "Pelanggan $id berhasil ditambahkan."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = db_error_message($e); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Tambah Pelanggan');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_pelanggan($v, $err, 'Simpan');
require __DIR__ . '/../layout/footer.php';
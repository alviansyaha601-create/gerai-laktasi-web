<?php
$base = '../'; $judul = 'Tambah Pengiriman'; $menu_aktif = 'pengiriman/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$v = ['nomor_resi' => '', 'nama_ekspedisi' => '', 'tanggal_kirim' => date('Y-m-d')]; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $v['status_pengiriman'] = 'Dikemas';
    $err = validasi_pengiriman($v);
    if (!$err) {
        try {
            $id = next_id($pdo, 'pengiriman', 'pengiriman_id', 'PG');
            $pdo->prepare('INSERT INTO pengiriman VALUES (?,?,?,?,?)')->execute([$id, $v['nomor_resi'], $v['nama_ekspedisi'], $v['tanggal_kirim'], $v['status_pengiriman']]);
            flash('ok', "Pengiriman $id berhasil ditambahkan."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = $e->getCode() === '23505' ? 'Nomor resi sudah dipakai pengiriman lain.' : db_error_message($e); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Tambah Pengiriman');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_pengiriman($v, $err, 'Simpan');
require __DIR__ . '/../layout/footer.php';
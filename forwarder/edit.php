<?php
$base = '../'; $judul = 'Edit Forwarder'; $menu_aktif = 'forwarder/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM forwarder WHERE forwarder_id = ?'); $st->execute([$id]); $row = $st->fetch();
if (!$row) { flash('err', 'Forwarder tidak ditemukan.'); redirect('index.php'); }
$v = ['forwarder_nama' => $row['forwarder_nama'], 'forwarder_kontak' => $row['forwarder_kontak']]; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $err = validasi_forwarder($v);
    if (!$err) {
        try {
            $pdo->prepare('UPDATE forwarder SET forwarder_nama = ?, forwarder_kontak = ? WHERE forwarder_id = ?')->execute([$v['forwarder_nama'], $v['forwarder_kontak'], $id]);
            flash('ok', "Forwarder $id diperbarui."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = db_error_message($e); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman("Edit Forwarder $id");
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_forwarder($v, $err, 'Simpan Perubahan');
require __DIR__ . '/../layout/footer.php';
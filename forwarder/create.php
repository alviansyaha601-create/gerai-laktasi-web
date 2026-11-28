<?php
$base = '../'; $judul = 'Tambah Forwarder'; $menu_aktif = 'forwarder/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$v = ['forwarder_nama' => '', 'forwarder_kontak' => '']; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $err = validasi_forwarder($v);
    if (!$err) {
        try {
            $id = dalam_transaksi($pdo, function (PDO $pdo) use ($v) {
                $id = next_id($pdo, 'forwarder', 'forwarder_id', 'FWD');
                $pdo->prepare('INSERT INTO forwarder VALUES (?,?,?)')->execute([$id, $v['forwarder_nama'], $v['forwarder_kontak']]);
                return $id;
            });
            flash('ok', "Forwarder $id berhasil ditambahkan."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = db_error_message($e); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Tambah Forwarder');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_forwarder($v, $err, 'Simpan');
require __DIR__ . '/../layout/footer.php';
<?php
$base = '../'; $judul = 'Tambah Supplier'; $menu_aktif = 'supplier/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$v = ['supplier_nama' => '', 'supplier_kontak' => '', 'jenis' => 'Dalam Negeri', 'kota' => '', 'npwp' => '', 'negara' => '', 'mata_uang' => '']; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = supplier_dari_post();
    $err = validasi_supplier($v);
    if (!$err) {
        try {
            $id = dalam_transaksi($pdo, function (PDO $pdo) use ($v) {
                $id = next_id($pdo, 'supplier', 'supplier_id', 'SUP');
                $pdo->prepare('INSERT INTO supplier VALUES (?,?,?)')->execute([$id, $v['supplier_nama'], $v['supplier_kontak']]);
                if ($v['jenis'] === 'Dalam Negeri') $pdo->prepare('INSERT INTO dalam_negeri VALUES (?,?,?)')->execute([$id, $v['kota'], $v['npwp']]);
                else $pdo->prepare('INSERT INTO luar_negeri VALUES (?,?,?)')->execute([$id, $v['negara'], $v['mata_uang']]);
                return $id;
            });
            flash('ok', "Supplier $id berhasil ditambahkan."); redirect('index.php');
        } catch (PDOException $e) {
            $err['umum'] = ($e->getCode() === '23505' && strpos($e->getMessage(), 'npwp') !== false) ? 'NPWP sudah dipakai supplier lain.' : db_error_message($e);
        }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Tambah Supplier');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_supplier($v, $err, 'Simpan');
require __DIR__ . '/../layout/footer.php';
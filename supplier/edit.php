<?php
$base = '../'; $judul = 'Edit Supplier'; $menu_aktif = 'supplier/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare("SELECT s.*, dn.kota, dn.npwp, ln.negara, ln.mata_uang,
    CASE WHEN dn.supplier_id IS NOT NULL THEN 'Dalam Negeri' ELSE 'Luar Negeri' END AS jenis
    FROM supplier s LEFT JOIN dalam_negeri dn ON dn.supplier_id = s.supplier_id LEFT JOIN luar_negeri ln ON ln.supplier_id = s.supplier_id WHERE s.supplier_id = ?");
$st->execute([$id]); $row = $st->fetch();
if (!$row) { flash('err', 'Supplier tidak ditemukan.'); redirect('index.php'); }
$v = ['supplier_nama' => $row['supplier_nama'], 'supplier_kontak' => $row['supplier_kontak'], 'jenis' => $row['jenis'],
      'kota' => (string)$row['kota'], 'npwp' => trim((string)$row['npwp']), 'negara' => (string)$row['negara'], 'mata_uang' => trim((string)$row['mata_uang'])]; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = supplier_dari_post(); $v['jenis'] = $row['jenis'];   // jenis tidak bisa diganti
    $err = validasi_supplier($v);
    if (!$err) {
        try {
            dalam_transaksi($pdo, function (PDO $pdo) use ($v, $id) {
                $pdo->prepare('UPDATE supplier SET supplier_nama = ?, supplier_kontak = ? WHERE supplier_id = ?')->execute([$v['supplier_nama'], $v['supplier_kontak'], $id]);
                if ($v['jenis'] === 'Dalam Negeri') $pdo->prepare('UPDATE dalam_negeri SET kota = ?, npwp = ? WHERE supplier_id = ?')->execute([$v['kota'], $v['npwp'], $id]);
                else $pdo->prepare('UPDATE luar_negeri SET negara = ?, mata_uang = ? WHERE supplier_id = ?')->execute([$v['negara'], $v['mata_uang'], $id]);
            });
            flash('ok', "Supplier $id diperbarui."); redirect('index.php');
        } catch (PDOException $e) {
            $err['umum'] = ($e->getCode() === '23505' && strpos($e->getMessage(), 'npwp') !== false) ? 'NPWP sudah dipakai supplier lain.' : db_error_message($e);
        }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman("Edit Supplier $id");
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_supplier($v, $err, 'Simpan Perubahan', true);
require __DIR__ . '/../layout/footer.php';
<?php
$base = '../'; $judul = 'Tambah Produk'; $menu_aktif = 'produk/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$v = ['produk_nama' => '', 'produk_deskripsi' => '', 'harga_beli_terakhir' => '0', 'harga_jual' => '0', 'jumlah_stok' => '0', 'foto' => '']; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $err = validasi_produk($v);
    if (!$err) {
        try {
            $sku = next_id($pdo, 'produk', 'sku', 'SKU');
            $foto = simpan_foto($sku);
            $pdo->prepare('INSERT INTO produk (sku, produk_nama, produk_deskripsi, harga_beli_terakhir, harga_jual, foto, jumlah_stok) VALUES (?,?,?,?,?,?,?)')
                ->execute([$sku, $v['produk_nama'], $v['produk_deskripsi'] ?: null, $v['harga_beli_terakhir'], $v['harga_jual'], $foto, $v['jumlah_stok']]);
            flash('ok', "Produk $sku berhasil ditambahkan."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = db_error_message($e);
        } catch (RuntimeException $e) { $err['foto'] = $e->getMessage(); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Tambah Produk');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_produk($v, $err, 'Simpan');
require __DIR__ . '/../layout/footer.php';
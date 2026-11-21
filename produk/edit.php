<?php
$base = '../'; $judul = 'Ubah Produk'; $menu_aktif = 'produk/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM produk WHERE sku = ?'); $st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Produk tidak ditemukan.'); redirect('index.php'); }
$v = ['produk_nama' => $p['produk_nama'], 'produk_deskripsi' => (string)$p['produk_deskripsi'], 'harga_beli_terakhir' => (string)(int)$p['harga_beli_terakhir'],
      'harga_jual' => (string)(int)$p['harga_jual'], 'jumlah_stok' => (string)$p['jumlah_stok'], 'foto' => (string)$p['foto']]; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['produk_nama', 'produk_deskripsi', 'harga_beli_terakhir', 'harga_jual', 'jumlah_stok'] as $k) $v[$k] = trim($_POST[$k] ?? '');
    $err = validasi_produk($v);
    if (!$err) {
        try {
            $foto = simpan_foto($id) ?? $p['foto'];
            $pdo->prepare('UPDATE produk SET produk_nama=?, produk_deskripsi=?, harga_beli_terakhir=?, harga_jual=?, jumlah_stok=?, foto=?, tanggal_pembaruan=CURRENT_DATE WHERE sku=?')
                ->execute([$v['produk_nama'], $v['produk_deskripsi'] ?: null, $v['harga_beli_terakhir'], $v['harga_jual'], $v['jumlah_stok'], $foto, $id]);
            flash('ok', "Produk $id diperbarui."); redirect('index.php');
        } catch (PDOException $e) { $err['umum'] = db_error_message($e);
        } catch (RuntimeException $e) { $err['foto'] = $e->getMessage(); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Ubah Produk ' . $id);
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_produk($v, $err, 'Perbarui');
require __DIR__ . '/../layout/footer.php';
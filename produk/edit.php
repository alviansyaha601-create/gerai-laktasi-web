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
    $stokLama = trim($_POST['stok_lama'] ?? '');   // stok yang tampil saat form dibuka
    $err = validasi_produk($v);
    if (!$err) {
        try {
            $foto = simpan_foto($id) ?? $p['foto'];
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT jumlah_stok FROM produk WHERE sku = ? FOR UPDATE'); $q->execute([$id]); $stokKini = (int)$q->fetchColumn();
            // Stok hanya ditimpa bila diubah di form DAN stok di database belum berubah sejak form dibuka.
            // Kalau tidak diubah, stok terbaru (mis. akibat pesanan baru) dibiarkan.
            $ubahStok = $stokLama !== '' && (string)$v['jumlah_stok'] !== $stokLama;
            if ($ubahStok && (string)$stokKini !== $stokLama) throw new RuntimeException("Stok produk sudah berubah sejak form dibuka (sekarang $stokKini). Muat ulang halaman lalu ubah lagi.");
            $stokBaru = $ubahStok ? (int)$v['jumlah_stok'] : $stokKini;
            $pdo->prepare('UPDATE produk SET produk_nama=?, produk_deskripsi=?, harga_beli_terakhir=?, harga_jual=?, jumlah_stok=?, foto=?, tanggal_pembaruan=CURRENT_DATE WHERE sku=?')
                ->execute([$v['produk_nama'], $v['produk_deskripsi'] ?: null, $v['harga_beli_terakhir'], $v['harga_jual'], $stokBaru, $foto, $id]);
            $pdo->commit();
            flash('ok', "Produk $id diperbarui."); redirect('index.php');
        } catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $err['umum'] = db_error_message($e);
        } catch (RuntimeException $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); $err['umum'] = $e->getMessage(); } else $err['foto'] = $e->getMessage(); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Ubah Produk ' . $id);
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
form_produk($v, $err, 'Perbarui', (string)$p['jumlah_stok']);
require __DIR__ . '/../layout/footer.php';
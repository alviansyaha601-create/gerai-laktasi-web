<?php
// Ajukan retur untuk satu item pesanan (biasanya dari tombol "Ajukan Retur" di Detail Pesanan).
$base = '../'; $judul = 'Ajukan Retur'; $menu_aktif = 'retur/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_form.php';
$items = $pdo->query("SELECT d.detail_pesanan_id, d.pesanan_id, d.jumlah_barang, pr.produk_nama, pl.pelanggan_nama
    FROM detail_pesanan d JOIN produk pr ON pr.sku = d.sku JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id
    LEFT JOIN retur r ON r.detail_pesanan_id = d.detail_pesanan_id WHERE r.retur_id IS NULL AND ps.status_pesanan IN ('Dikirim','Selesai')
    ORDER BY d.pesanan_id, d.detail_pesanan_id")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$v = ['detail_pesanan_id' => trim($_GET['detail'] ?? ''), 'tanggal_retur' => date('Y-m-d'), 'jumlah_retur' => '1', 'alasan_retur' => '', 'jenis_penyelesaian' => 'Refund']; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    if (!isset($items[$v['detail_pesanan_id']])) $err['umum'] = 'Pilih item pesanan yang valid (pesanan sudah dikirim dan belum pernah diretur).';
    else {
        [$ok, $msg] = retur_ajukan($pdo, $v['detail_pesanan_id'], $v['tanggal_retur'], $v['jumlah_retur'], $v['alasan_retur'], $v['jenis_penyelesaian']);
        if ($ok) { flash('ok', $msg); redirect('index.php'); }
        $err['umum'] = $msg;
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Ajukan Retur');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
?>
<form method="post" class="card form-card">
  <label>Item pesanan yang diretur</label>
  <select name="detail_pesanan_id"><option value="">- pilih item pesanan -</option>
    <?php foreach ($items as $id => $it): ?><option value="<?= e($id) ?>" <?= $v['detail_pesanan_id'] === $id ? 'selected' : '' ?>><?= e("{$it['pesanan_id']} · {$it['produk_nama']} × {$it['jumlah_barang']} · {$it['pelanggan_nama']}") ?></option><?php endforeach; ?>
  </select>
  <div class="dua-kolom">
    <div><label>Tanggal retur</label><input type="date" name="tanggal_retur" value="<?= e($v['tanggal_retur']) ?>"></div>
    <div><label>Jumlah retur</label><input name="jumlah_retur" value="<?= e($v['jumlah_retur']) ?>" inputmode="numeric"></div>
  </div>
  <label>Alasan retur</label><input name="alasan_retur" value="<?= e($v['alasan_retur']) ?>" maxlength="100">
  <label>Jenis penyelesaian yang diminta</label><select name="jenis_penyelesaian"><?php opsi(PENYELESAIAN_RETUR, $v['jenis_penyelesaian']); ?></select>
  <p class="muted">Kondisi barang diisi saat barang diterima dan diperiksa (tombol Periksa di daftar Retur).</p>
  <div class="form-aksi"><button class="btn">Ajukan Retur</button><a class="btn abu" href="index.php">Batal</a></div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
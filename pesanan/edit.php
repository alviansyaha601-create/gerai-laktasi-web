<?php
// Ubah status pesanan, voucher, pengiriman, dan pembayaran. Item tidak diubah di sini
// (untuk koreksi item: batalkan/hapus pesanan lalu buat baru). Status Dibatalkan mengembalikan stok.
$base = '../'; $judul = 'Edit Pesanan'; $menu_aktif = 'pesanan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM pesanan WHERE pesanan_id = ?'); $st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('index.php'); }
$batal = $p['status_pesanan'] === 'Dibatalkan';
$v = ['status_pesanan' => $p['status_pesanan'], 'potongan_voucher' => (string)(int)$p['potongan_voucher'], 'pengiriman_id' => (string)$p['pengiriman_id'],
      'status_pembayaran' => $p['status_pembayaran'], 'tanggal_pembayaran' => (string)$p['tanggal_pembayaran'], 'metode_pembayaran' => (string)$p['metode_pembayaran']];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    if (!in_array($v['status_pesanan'], status_boleh($p['status_pesanan']), true)) $err['status_pesanan'] = 'Perubahan status tidak sesuai alur (Diproses, Dikemas, Dikirim, Selesai).';
    elseif (in_array($v['status_pesanan'], ['Dikirim', 'Selesai'], true) && $v['pengiriman_id'] === '') $err['status_pesanan'] = 'Pilih pengiriman (nomor resi) dulu sebelum status Dikirim atau Selesai.';
    if ($batal && $v['status_pesanan'] !== 'Dibatalkan') $err['status_pesanan'] = 'Pesanan yang sudah dibatalkan tidak bisa diaktifkan lagi (stok sudah dikembalikan). Buat pesanan baru.';
    if (!ctype_digit($v['potongan_voucher'])) $err['potongan_voucher'] = 'Voucher harus angka bulat >= 0.';
    elseif ((int)$v['potongan_voucher'] > (int)$p['total_pesanan']) $err['potongan_voucher'] = 'Voucher tidak boleh melebihi total (' . rupiah($p['total_pesanan']) . ').';
    $err += validasi_pembayaran($v);
    if (!$err) {
        try {
            $pdo->beginTransaction();
            if (!$batal && $v['status_pesanan'] === 'Dibatalkan') {
                // pesanan dibatalkan: kembalikan stok semua item
                $pdo->prepare('UPDATE produk pr SET jumlah_stok = pr.jumlah_stok + d.jumlah_barang, tanggal_pembaruan = CURRENT_DATE
                               FROM detail_pesanan d WHERE d.sku = pr.sku AND d.pesanan_id = ?')->execute([$id]);
            }
            $voucher = (int)$v['potongan_voucher'];
            $pdo->prepare('UPDATE pesanan SET status_pesanan=?, potongan_voucher=?, pengiriman_id=?, tanggal_pembayaran=?, metode_pembayaran=?, jumlah_pembayaran=?, status_pembayaran=? WHERE pesanan_id=?')
                ->execute([$v['status_pesanan'], $voucher, $v['pengiriman_id'] ?: null, $v['tanggal_pembayaran'] ?: null, $v['metode_pembayaran'] ?: null,
                           jumlah_bayar($v, (int)$p['total_pesanan'], $voucher), $v['status_pembayaran'], $id]);
            $pdo->commit();
            flash('ok', "Pesanan $id diperbarui." . (!$batal && $v['status_pesanan'] === 'Dibatalkan' ? ' Stok produk dikembalikan.' : ''));
            redirect("detail.php?id=$id");
        } catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $err['umum'] = db_error_message($e); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Edit Pesanan ' . $id, '<a class="btn abu" href="detail.php?id=' . e($id) . '">Batal</a>');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
?>
<form method="post" class="card form-card">
  <div class="muted">Total pesanan: <b><?= rupiah($p['total_pesanan']) ?></b> (item tidak bisa diubah dari halaman ini)</div>
  <label>Status pesanan</label>
  <select name="status_pesanan"><?php foreach (status_boleh($p['status_pesanan']) as $s): ?><option <?= $v['status_pesanan'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
  <?php if (isset($err['status_pesanan'])): ?><div class="err-text"><?= e($err['status_pesanan']) ?></div><?php endif; ?>
  <label>Potongan voucher (Rp)</label><input name="potongan_voucher" value="<?= e($v['potongan_voucher']) ?>" inputmode="numeric">
  <?php if (isset($err['potongan_voucher'])): ?><div class="err-text"><?= e($err['potongan_voucher']) ?></div><?php endif; ?>
  <label>Pengiriman</label><select name="pengiriman_id"><?php opsi_pengiriman($pdo, $v['pengiriman_id'] ?: null); ?></select>
  <?php bagian_pembayaran($v, $err); ?>
  <div class="form-aksi"><button class="btn">Simpan Perubahan</button><a class="btn abu" href="detail.php?id=<?= e($id) ?>">Batal</a></div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
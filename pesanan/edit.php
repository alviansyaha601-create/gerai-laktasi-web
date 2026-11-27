<?php
// Ubah voucher, pengiriman, dan data pembayaran. Status pesanan dan status pembayaran diubah lewat
// dropdown di daftar pesanan (status.php). Item tidak diubah di sini (koreksi item: hapus pesanan lalu buat baru).
$base = '../'; $judul = 'Edit Pesanan'; $menu_aktif = 'pesanan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM pesanan WHERE pesanan_id = ?'); $st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('index.php'); }
$v = ['potongan_voucher' => (string)(int)$p['potongan_voucher'], 'pengiriman_id' => (string)$p['pengiriman_id'],
      'tanggal_pembayaran' => (string)$p['tanggal_pembayaran'], 'metode_pembayaran' => (string)$p['metode_pembayaran']];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $v['status_pembayaran'] = $p['status_pembayaran'];   // tidak diubah di sini
    if (!ctype_digit($v['potongan_voucher'])) $err['potongan_voucher'] = 'Voucher harus angka bulat >= 0.';
    elseif ((int)$v['potongan_voucher'] > (int)$p['total_pesanan']) $err['potongan_voucher'] = 'Voucher tidak boleh melebihi total (' . rupiah($p['total_pesanan']) . ').';
    $err += validasi_pembayaran($v);
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $voucher = (int)$v['potongan_voucher'];
            $pdo->prepare('UPDATE pesanan SET potongan_voucher=?, pengiriman_id=?, tanggal_pembayaran=?, metode_pembayaran=?, jumlah_pembayaran=? WHERE pesanan_id=?')
                ->execute([$voucher, $v['pengiriman_id'] ?: null, $v['tanggal_pembayaran'] ?: null, $v['metode_pembayaran'] ?: null,
                           jumlah_bayar($v, (int)$p['total_pesanan'], $voucher), $id]);
            $pdo->commit();
            flash('ok', "Pesanan $id diperbarui.");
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
  <div class="muted" style="margin-top:6px">Status pesanan: <?= badge($p['status_pesanan']) ?> &nbsp; Status pembayaran: <?= badge($p['status_pembayaran']) ?> &nbsp;· ubah lewat dropdown di daftar pesanan.</div>
  <label>Potongan voucher (Rp)</label><input name="potongan_voucher" value="<?= e($v['potongan_voucher']) ?>" inputmode="numeric">
  <?php if (isset($err['potongan_voucher'])): ?><div class="err-text"><?= e($err['potongan_voucher']) ?></div><?php endif; ?>
  <label>Pengiriman</label><select name="pengiriman_id"><?php opsi_pengiriman($pdo, $v['pengiriman_id'] ?: null); ?></select>
  <?php bagian_pembayaran($v, $err); ?>
  <div class="form-aksi"><button class="btn">Simpan Perubahan</button><a class="btn abu" href="detail.php?id=<?= e($id) ?>">Batal</a></div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
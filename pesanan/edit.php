<?php
// Ubah saluran dan potongan voucher. Status, pembayaran, dan pengiriman memakai tombol di Detail Pesanan
// (Konfirmasi Pembayaran, Serahkan ke Kurir) atau dropdown di daftar. Item tidak diubah di sini
// (koreksi item: batalkan/hapus pesanan lalu buat baru).
$base = '../'; $judul = 'Edit Pesanan'; $menu_aktif = 'pesanan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT * FROM pesanan WHERE pesanan_id = ?'); $st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('index.php'); }
$saluran = $pdo->query('SELECT saluran_id, saluran_nama FROM saluran ORDER BY saluran_nama')->fetchAll();
$terkunci = $p['status_pembayaran'] === 'Lunas' || $p['status_pesanan'] === 'Dibatalkan';
$v = ['saluran_id' => $p['saluran_id'], 'potongan_voucher' => (string)(int)$p['potongan_voucher']];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$terkunci) {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    if (!ctype_digit($v['potongan_voucher'])) $err['potongan_voucher'] = 'Voucher harus angka bulat >= 0.';
    if (!in_array($v['saluran_id'], array_column($saluran, 'saluran_id'), true)) $err['saluran_id'] = 'Pilih saluran.';
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT * FROM pesanan WHERE pesanan_id = ? FOR UPDATE'); $q->execute([$id]); $cur = $q->fetch();
            if ($cur['status_pembayaran'] === 'Lunas' || $cur['status_pesanan'] === 'Dibatalkan') throw new RuntimeException('Pesanan ini sudah Lunas atau dibatalkan sehingga tidak bisa diubah.');
            if ((int)$v['potongan_voucher'] > (int)$cur['total_pesanan']) throw new RuntimeException('Voucher tidak boleh melebihi total (' . rupiah($cur['total_pesanan']) . ').');
            $pdo->prepare('UPDATE pesanan SET saluran_id = ?, potongan_voucher = ? WHERE pesanan_id = ?')->execute([$v['saluran_id'], (int)$v['potongan_voucher'], $id]);
            $pdo->commit();
            flash('ok', "Pesanan $id diperbarui.");
            redirect("detail.php?id=$id");
        } catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $err['umum'] = db_error_message($e);
        } catch (RuntimeException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $err['umum'] = $e->getMessage(); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Edit Pesanan ' . $id, '<a class="btn abu" href="detail.php?id=' . e($id) . '">Batal</a>');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
?>
<form method="post" class="card form-card">
  <div class="muted">Total pesanan: <b><?= rupiah($p['total_pesanan']) ?></b> (item tidak bisa diubah dari halaman ini)</div>
  <div class="muted" style="margin-top:6px">Status pesanan: <?= badge($p['status_pesanan']) ?> &nbsp; Status pembayaran: <?= badge($p['status_pembayaran']) ?></div>
  <?php if ($terkunci): ?><div class="alert err" style="margin-top:14px">Pesanan ini <?= $p['status_pesanan'] === 'Dibatalkan' ? 'sudah dibatalkan' : 'sudah Lunas' ?> sehingga saluran dan voucher tidak bisa diubah.</div><?php endif; ?>
  <label>Saluran penjualan</label>
  <select name="saluran_id" <?= $terkunci ? 'disabled' : '' ?>><?php foreach ($saluran as $s): ?><option value="<?= e($s['saluran_id']) ?>" <?= $v['saluran_id'] === $s['saluran_id'] ? 'selected' : '' ?>><?= e($s['saluran_nama']) ?></option><?php endforeach; ?></select>
  <?php if (isset($err['saluran_id'])): ?><div class="err-text"><?= e($err['saluran_id']) ?></div><?php endif; ?>
  <label>Potongan voucher (Rp)</label><input name="potongan_voucher" value="<?= e($v['potongan_voucher']) ?>" inputmode="numeric" <?= $terkunci ? 'disabled' : '' ?>>
  <?php if (isset($err['potongan_voucher'])): ?><div class="err-text"><?= e($err['potongan_voucher']) ?></div><?php endif; ?>
  <div class="form-aksi"><?php if (!$terkunci): ?><button class="btn">Simpan Perubahan</button><?php endif; ?><a class="btn abu" href="detail.php?id=<?= e($id) ?>">Kembali</a></div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
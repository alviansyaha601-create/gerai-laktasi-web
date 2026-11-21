<?php
const STATUS_KIRIM = ['Dikemas', 'Dalam Perjalanan', 'Terkirim', 'Gagal'];
const EKSPEDISI = ['JNE', 'J&T Express', 'SiCepat', 'Anteraja', 'Ninja Xpress', 'ID Express', 'GoSend', 'GrabExpress'];
function validasi_pengiriman(array $in): array {
    $err = [];
    if ($in['nomor_resi'] === '') $err['nomor_resi'] = 'Nomor resi wajib diisi.';
    elseif (strlen($in['nomor_resi']) > 30) $err['nomor_resi'] = 'Nomor resi maksimal 30 karakter.';
    if ($in['nama_ekspedisi'] === '') $err['nama_ekspedisi'] = 'Ekspedisi wajib diisi.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['tanggal_kirim'])) $err['tanggal_kirim'] = 'Tanggal kirim wajib diisi.';
    if (!in_array($in['status_pengiriman'], STATUS_KIRIM, true)) $err['status_pengiriman'] = 'Status tidak valid.';
    return $err;
}
function form_pengiriman(array $v, array $err, string $label): void { ?>
<form method="post" class="card form-card">
  <label>Nomor resi</label><input name="nomor_resi" value="<?= e($v['nomor_resi'] ?? '') ?>">
  <?php if (isset($err['nomor_resi'])): ?><div class="err-text"><?= e($err['nomor_resi']) ?></div><?php endif; ?>
  <label>Ekspedisi</label><input name="nama_ekspedisi" list="daftar-ekspedisi" value="<?= e($v['nama_ekspedisi'] ?? '') ?>">
  <datalist id="daftar-ekspedisi"><?php foreach (EKSPEDISI as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist>
  <?php if (isset($err['nama_ekspedisi'])): ?><div class="err-text"><?= e($err['nama_ekspedisi']) ?></div><?php endif; ?>
  <div class="dua-kolom">
    <div><label>Tanggal kirim</label><input type="date" name="tanggal_kirim" value="<?= e($v['tanggal_kirim'] ?? '') ?>">
      <?php if (isset($err['tanggal_kirim'])): ?><div class="err-text"><?= e($err['tanggal_kirim']) ?></div><?php endif; ?></div>
    <div><label>Status pengiriman</label><select name="status_pengiriman"><?php foreach (STATUS_KIRIM as $s): ?><option <?= ($v['status_pengiriman'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
      <?php if (isset($err['status_pengiriman'])): ?><div class="err-text"><?= e($err['status_pengiriman']) ?></div><?php endif; ?></div>
  </div>
  <div class="form-aksi"><button class="btn"><?= e($label) ?></button><a class="btn abu" href="index.php">Batal</a></div>
</form>
<?php }
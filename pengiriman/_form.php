<?php
const STATUS_KIRIM = ['Dikemas', 'Dalam Perjalanan', 'Terkirim', 'Gagal'];
const EKSPEDISI = ['JNE', 'J&T Express', 'SiCepat', 'Anteraja', 'Ninja Xpress', 'ID Express', 'GoSend', 'GrabExpress'];
function validasi_pengiriman(array $in): array {
    $err = [];
    if ($in['nomor_resi'] === '') $err['nomor_resi'] = 'Nomor resi wajib diisi.';
    elseif (strlen($in['nomor_resi']) > 30) $err['nomor_resi'] = 'Nomor resi maksimal 30 karakter.';
    if ($in['nama_ekspedisi'] === '') $err['nama_ekspedisi'] = 'Ekspedisi wajib diisi.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['tanggal_kirim'])) $err['tanggal_kirim'] = 'Tanggal kirim wajib diisi.';
    return $err;
}
function form_pengiriman(array $v, array $err, string $label): void { ?>
<form method="post" class="card form-card">
  <label>Nomor resi</label><input name="nomor_resi" value="<?= e($v['nomor_resi'] ?? '') ?>">
  <?php if (isset($err['nomor_resi'])): ?><div class="err-text"><?= e($err['nomor_resi']) ?></div><?php endif; ?>
  <label>Ekspedisi</label><input name="nama_ekspedisi" list="daftar-ekspedisi" value="<?= e($v['nama_ekspedisi'] ?? '') ?>">
  <datalist id="daftar-ekspedisi"><?php foreach (EKSPEDISI as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist>
  <?php if (isset($err['nama_ekspedisi'])): ?><div class="err-text"><?= e($err['nama_ekspedisi']) ?></div><?php endif; ?>
  <label>Tanggal kirim</label><input type="date" name="tanggal_kirim" value="<?= e($v['tanggal_kirim'] ?? '') ?>">
  <?php if (isset($err['tanggal_kirim'])): ?><div class="err-text"><?= e($err['tanggal_kirim']) ?></div><?php endif; ?>
  <p class="muted" style="margin:12px 0 0">Status awal pengiriman otomatis <b>Dikemas</b>. Statusnya diperbarui lewat dropdown di daftar pengiriman.</p>
  <div class="form-aksi"><button class="btn"><?= e($label) ?></button><a class="btn abu" href="index.php">Batal</a></div>
</form>
<?php }
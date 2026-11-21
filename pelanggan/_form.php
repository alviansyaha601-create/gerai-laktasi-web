<?php
// Form + validasi dipakai bersama create.php dan edit.php. Aturan sama dengan CHECK di database (Fase 3).
function validasi_pelanggan(array $in): array {
    $err = [];
    if ($in['pelanggan_nama'] === '') $err['pelanggan_nama'] = 'Nama wajib diisi.';
    if (!preg_match('/^0[0-9]{9,12}$/', $in['pelanggan_nomor_hp'])) $err['pelanggan_nomor_hp'] = 'No HP harus diawali 0 dan 10-13 digit angka.';
    if ($in['pelanggan_alamat'] === '') $err['pelanggan_alamat'] = 'Alamat wajib diisi.';
    return $err;
}
function form_pelanggan(array $v, array $err, string $label): void { ?>
<form method="post" class="card form-card">
  <?php foreach ([['pelanggan_nama', 'Nama pelanggan'], ['pelanggan_nomor_hp', 'No HP'], ['pelanggan_alamat', 'Alamat']] as [$f, $l]): ?>
    <label><?= e($l) ?></label><input name="<?= e($f) ?>" value="<?= e($v[$f] ?? '') ?>">
    <?php if (isset($err[$f])): ?><div class="err-text"><?= e($err[$f]) ?></div><?php endif; ?>
  <?php endforeach; ?>
  <div class="form-aksi"><button class="btn"><?= e($label) ?></button><a class="btn abu" href="index.php">Batal</a></div>
</form>
<?php }
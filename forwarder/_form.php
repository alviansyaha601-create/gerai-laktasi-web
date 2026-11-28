<?php
// Form + validasi forwarder (dipakai create/edit). Sama dengan CHECK tabel forwarder.
function validasi_forwarder(array $in): array {
    $err = [];
    if ($in['forwarder_nama'] === '') $err['forwarder_nama'] = 'Nama forwarder wajib diisi.';
    elseif (mb_strlen($in['forwarder_nama']) > 100) $err['forwarder_nama'] = 'Nama maksimal 100 karakter.';
    if (!preg_match('/^0[0-9]{9,12}$/', $in['forwarder_kontak'])) $err['forwarder_kontak'] = 'Kontak harus diawali 0 dan 10-13 digit angka.';
    return $err;
}
function form_forwarder(array $v, array $err, string $label): void { ?>
<form method="post" class="card form-card">
  <label>Nama forwarder</label><input name="forwarder_nama" value="<?= e($v['forwarder_nama']) ?>"><?php err_t($err, 'forwarder_nama'); ?>
  <label>Kontak</label><input name="forwarder_kontak" value="<?= e($v['forwarder_kontak']) ?>" inputmode="numeric"><?php err_t($err, 'forwarder_kontak'); ?>
  <div class="form-aksi"><button class="btn"><?= e($label) ?></button><a class="btn abu" href="index.php">Batal</a></div>
</form>
<?php }
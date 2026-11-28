<?php
// Form + validasi supplier. Supplier = Dalam Negeri (kota, NPWP 16 digit) ATAU Luar Negeri (negara, mata uang 3 huruf).
const JENIS_SUPPLIER = ['Dalam Negeri', 'Luar Negeri'];
function validasi_supplier(array $in): array {
    $err = [];
    if ($in['supplier_nama'] === '') $err['supplier_nama'] = 'Nama supplier wajib diisi.';
    elseif (mb_strlen($in['supplier_nama']) > 100) $err['supplier_nama'] = 'Nama maksimal 100 karakter.';
    if (!preg_match('/^0[0-9]{9,12}$/', $in['supplier_kontak'])) $err['supplier_kontak'] = 'Kontak harus diawali 0 dan 10-13 digit angka.';
    if (!in_array($in['jenis'], JENIS_SUPPLIER, true)) { $err['jenis'] = 'Pilih jenis supplier.'; return $err; }
    if ($in['jenis'] === 'Dalam Negeri') {
        if ($in['kota'] === '') $err['kota'] = 'Kota wajib diisi.';
        elseif (mb_strlen($in['kota']) > 50) $err['kota'] = 'Kota maksimal 50 karakter.';
        if (!preg_match('/^[0-9]{16}$/', $in['npwp'])) $err['npwp'] = 'NPWP harus 16 digit angka.';
    } else {
        if ($in['negara'] === '') $err['negara'] = 'Negara wajib diisi.';
        elseif (mb_strlen($in['negara']) > 50) $err['negara'] = 'Negara maksimal 50 karakter.';
        if (!preg_match('/^[A-Z]{3}$/', $in['mata_uang'])) $err['mata_uang'] = 'Mata uang 3 huruf kapital (contoh USD).';
    }
    return $err;
}
// $kunciJenis = true saat edit: jenis tidak bisa diganti.
function form_supplier(array $v, array $err, string $label, bool $kunciJenis = false): void { ?>
<form method="post" class="card form-card">
  <label>Nama supplier</label><input name="supplier_nama" value="<?= e($v['supplier_nama']) ?>"><?php err_t($err, 'supplier_nama'); ?>
  <label>Kontak</label><input name="supplier_kontak" value="<?= e($v['supplier_kontak']) ?>" inputmode="numeric"><?php err_t($err, 'supplier_kontak'); ?>
  <label>Jenis supplier</label>
  <?php if ($kunciJenis): ?>
    <input value="<?= e($v['jenis']) ?>" disabled><input type="hidden" name="jenis" value="<?= e($v['jenis']) ?>">
  <?php else: ?>
    <select name="jenis" id="jenis"><?php opsi(JENIS_SUPPLIER, $v['jenis']); ?></select><?php err_t($err, 'jenis'); ?>
  <?php endif; ?>
  <div id="blok-dn" class="dua-kolom">
    <div><label>Kota</label><input name="kota" value="<?= e($v['kota']) ?>"><?php err_t($err, 'kota'); ?></div>
    <div><label>NPWP (16 digit)</label><input name="npwp" value="<?= e($v['npwp']) ?>" inputmode="numeric" maxlength="16"><?php err_t($err, 'npwp'); ?></div>
  </div>
  <div id="blok-ln" class="dua-kolom">
    <div><label>Negara</label><input name="negara" value="<?= e($v['negara']) ?>"><?php err_t($err, 'negara'); ?></div>
    <div><label>Mata uang (3 huruf)</label><input name="mata_uang" value="<?= e($v['mata_uang']) ?>" maxlength="3" style="text-transform:uppercase"><?php err_t($err, 'mata_uang'); ?></div>
  </div>
  <div class="form-aksi"><button class="btn"><?= e($label) ?></button><a class="btn abu" href="index.php">Batal</a></div>
</form>
<script>
(function(){
  var j=document.querySelector('[name=jenis]'), dn=document.getElementById('blok-dn'), ln=document.getElementById('blok-ln');
  function tampil(){ var d=j.value==='Dalam Negeri'; dn.style.display=d?'':'none'; ln.style.display=d?'none':''; }
  j.addEventListener('change',tampil); tampil();
})();
</script>
<?php }
function supplier_dari_post(): array {
    $v = [];
    foreach (['supplier_nama','supplier_kontak','jenis','kota','npwp','negara','mata_uang'] as $k) $v[$k] = trim($_POST[$k] ?? '');
    $v['mata_uang'] = strtoupper($v['mata_uang']);
    return $v;
}
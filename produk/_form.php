<?php
// Bersama index/create/edit produk. Aturan sama dengan CHECK tabel produk (Fase 3).
const FOTO_DIR = __DIR__ . '/../uploads/produk/';

// URL foto bila file-nya ada di uploads/produk/, selain itu null (kartu pakai latar warna).
function foto_url(?string $foto): ?string {
    return ($foto && is_file(FOTO_DIR . basename($foto))) ? '../uploads/produk/' . rawurlencode(basename($foto)) : null;
}

function validasi_produk(array $in): array {
    $err = [];
    if ($in['produk_nama'] === '') $err['produk_nama'] = 'Nama produk wajib diisi.';
    foreach (['harga_beli_terakhir' => 'Harga beli', 'harga_jual' => 'Harga jual', 'jumlah_stok' => 'Jumlah stok'] as $f => $l)
        if (!ctype_digit($in[$f])) $err[$f] = "$l harus angka bulat >= 0.";
    return $err;
}

// Simpan foto upload. Mengembalikan nama file, null bila tidak ada upload; melempar RuntimeException bila tidak valid.
function simpan_foto(string $sku): ?string {
    if (empty($_FILES['foto']['name']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES['foto'];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload foto gagal.');
    if ($f['size'] > 2 * 1024 * 1024) throw new RuntimeException('Ukuran foto maksimal 2 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    if (!is_dir(FOTO_DIR)) mkdir(FOTO_DIR, 0777, true);
    $nama = strtolower($sku) . '.' . $ext;
    foreach (glob(FOTO_DIR . strtolower($sku) . '.*') ?: [] as $lama) unlink($lama); // ganti foto lama
    if (!move_uploaded_file($f['tmp_name'], FOTO_DIR . $nama)) throw new RuntimeException('Foto tidak bisa disimpan.');
    return $nama;
}

function form_produk(array $v, array $err, string $label, ?string $stokLama = null): void { ?>
<form method="post" enctype="multipart/form-data" class="card form-card">
  <?php if ($stokLama !== null): ?><input type="hidden" name="stok_lama" value="<?= e($stokLama) ?>"><?php endif; ?>
  <label>Nama produk</label><input name="produk_nama" value="<?= e($v['produk_nama'] ?? '') ?>">
  <?php if (isset($err['produk_nama'])): ?><div class="err-text"><?= e($err['produk_nama']) ?></div><?php endif; ?>
  <label>Deskripsi</label><textarea name="produk_deskripsi" rows="3"><?= e($v['produk_deskripsi'] ?? '') ?></textarea>
  <div class="dua-kolom">
    <div><label>Harga beli terakhir (Rp)</label><input name="harga_beli_terakhir" value="<?= e($v['harga_beli_terakhir'] ?? '0') ?>" inputmode="numeric">
      <?php if (isset($err['harga_beli_terakhir'])): ?><div class="err-text"><?= e($err['harga_beli_terakhir']) ?></div><?php endif; ?></div>
    <div><label>Harga jual (Rp)</label><input name="harga_jual" value="<?= e($v['harga_jual'] ?? '0') ?>" inputmode="numeric">
      <?php if (isset($err['harga_jual'])): ?><div class="err-text"><?= e($err['harga_jual']) ?></div><?php endif; ?></div>
  </div>
  <label>Jumlah stok</label><input name="jumlah_stok" value="<?= e($v['jumlah_stok'] ?? '0') ?>" inputmode="numeric">
  <?php if (isset($err['jumlah_stok'])): ?><div class="err-text"><?= e($err['jumlah_stok']) ?></div><?php endif; ?>
  <label>Foto produk <span class="muted">(JPG/PNG/WEBP, maks 2 MB, opsional)</span></label>
  <label class="dropzone" style="margin:0;font-weight:600">
    <img id="prev" src="<?= e(foto_url($v['foto'] ?? null) ?? '') ?>" alt="" style="<?= foto_url($v['foto'] ?? null) ? '' : 'display:none' ?>">
    <span id="prev-teks"><?= foto_url($v['foto'] ?? null) ? 'Klik untuk mengganti foto' : 'Klik untuk memilih foto produk' ?></span>
    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
      onchange="var f=this.files[0];if(f){var i=document.getElementById('prev');i.src=URL.createObjectURL(f);i.style.display='block';document.getElementById('prev-teks').textContent=f.name}">
  </label>
  <?php if (isset($err['foto'])): ?><div class="err-text"><?= e($err['foto']) ?></div><?php endif; ?>
  <div class="form-aksi"><button class="btn"><?= e($label) ?></button><a class="btn abu" href="index.php">Batal</a></div>
</form>
<?php }
<?php
$base = '../'; $judul = 'Buat Pengadaan'; $menu_aktif = 'pengadaan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/pengadaan_aksi.php';
$supplier = $pdo->query('SELECT supplier_id, supplier_nama FROM supplier ORDER BY supplier_id')->fetchAll();
$forwarder = $pdo->query('SELECT forwarder_id, forwarder_nama FROM forwarder ORDER BY forwarder_id')->fetchAll();
$produk = $pdo->query('SELECT sku, produk_nama, harga_beli_terakhir, jumlah_stok FROM produk ORDER BY sku')->fetchAll();
$v = ['supplier_id' => '', 'forwarder_id' => '', 'tanggal_pengadaan' => date('Y-m-d')]; $err = [];
$baris = [['sku' => '', 'qty' => '1', 'harga' => '']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    if (!in_array($v['supplier_id'], array_column($supplier, 'supplier_id'), true)) $err['supplier_id'] = 'Pilih supplier.';
    if ($v['forwarder_id'] !== '' && !in_array($v['forwarder_id'], array_column($forwarder, 'forwarder_id'), true)) $err['forwarder_id'] = 'Forwarder tidak valid.';
    if (!tanggal_ok($v['tanggal_pengadaan'])) $err['tanggal_pengadaan'] = 'Tanggal wajib diisi dan tidak boleh di masa depan.';
    $baris = []; $bersih = []; $skuAda = array_column($produk, 'sku');
    foreach (($_POST['sku'] ?? []) as $i => $sku) {
        $b = ['sku' => trim($sku), 'qty' => trim($_POST['qty'][$i] ?? ''), 'harga' => trim($_POST['harga'][$i] ?? '')];
        $baris[] = $b;
        if ($b['sku'] === '' && $b['harga'] === '') continue;   // baris kosong diabaikan
        if (!in_array($b['sku'], $skuAda, true)) { $err['item'] = 'Pilih produk yang valid di setiap baris.'; continue; }
        if (!ctype_digit($b['qty']) || (int)$b['qty'] < 1) { $err['item'] = 'Jumlah harus angka >= 1.'; continue; }
        if (!ctype_digit($b['harga'])) { $err['item'] = 'Harga beli harus angka >= 0 (tanpa titik).'; continue; }
        if (isset($bersih[$b['sku']])) { $err['item'] = "Produk {$b['sku']} muncul dua kali; gabungkan jumlahnya dalam satu baris."; continue; }
        $bersih[$b['sku']] = ['sku' => $b['sku'], 'qty' => (int)$b['qty'], 'harga' => (int)$b['harga']];
    }
    if (!$baris) $baris = [['sku' => '', 'qty' => '1', 'harga' => '']];
    if (!$bersih && !isset($err['item'])) $err['item'] = 'Tambahkan minimal satu produk.';
    if (!$err) {
        [$ok, $hasil] = pengadaan_buat($pdo, $v['supplier_id'], $v['forwarder_id'] ?: null, $v['tanggal_pengadaan'], array_values($bersih));
        if ($ok) { flash('ok', "Pengadaan $hasil dibuat (status Dipesan). Stok bertambah setelah barang diterima."); redirect("detail.php?id=$hasil"); }
        $err['umum'] = $hasil;
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Buat Pengadaan', '<a class="btn abu" href="index.php">Batal</a>');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
?>
<form method="post" class="form-lebar">
<div class="grid g2">
  <div class="card"><h2>Data Pengadaan</h2>
    <label>Supplier</label>
    <select name="supplier_id"><option value="">- pilih supplier -</option><?php foreach ($supplier as $s): ?><option value="<?= e($s['supplier_id']) ?>" <?= $v['supplier_id'] === $s['supplier_id'] ? 'selected' : '' ?>><?= e($s['supplier_id'] . ' · ' . $s['supplier_nama']) ?></option><?php endforeach; ?></select><?php err_t($err, 'supplier_id'); ?>
    <label>Forwarder <small class="muted">(opsional, untuk barang impor)</small></label>
    <select name="forwarder_id"><option value="">- tanpa forwarder -</option><?php foreach ($forwarder as $f): ?><option value="<?= e($f['forwarder_id']) ?>" <?= $v['forwarder_id'] === $f['forwarder_id'] ? 'selected' : '' ?>><?= e($f['forwarder_id'] . ' · ' . $f['forwarder_nama']) ?></option><?php endforeach; ?></select><?php err_t($err, 'forwarder_id'); ?>
    <label>Tanggal pengadaan</label><input type="date" name="tanggal_pengadaan" value="<?= e($v['tanggal_pengadaan']) ?>"><?php err_t($err, 'tanggal_pengadaan'); ?>
  </div>
  <div class="card"><h2>Ringkasan</h2>
    <div class="mini"><span>Status awal</span><b><?= badge('Dipesan') ?></b></div>
    <p class="muted" style="margin:10px 0 0">Stok produk baru bertambah saat barang diterima lewat tombol "Terima Barang" di Detail Pengadaan.</p>
    <div class="total-box"><div class="besar"><span>Total pengadaan</span><b id="t-total">Rp 0</b></div></div>
  </div>
</div>
<div class="card"><h2>Item Pengadaan <small>harga beli terisi dari harga beli terakhir, boleh diubah</small></h2>
  <?php err_t($err, 'item'); ?>
  <div id="daftar-item">
  <?php foreach ($baris as $b): ?>
    <div class="baris-item">
      <select name="sku[]" class="i-sku"><option value="">- pilih produk -</option>
        <?php foreach ($produk as $pr): ?><option value="<?= e($pr['sku']) ?>" data-harga="<?= (int)$pr['harga_beli_terakhir'] ?>" <?= $b['sku'] === $pr['sku'] ? 'selected' : '' ?>><?= e($pr['sku'] . ' · ' . $pr['produk_nama'] . ' · stok ' . $pr['jumlah_stok']) ?></option><?php endforeach; ?>
      </select>
      <input name="qty[]" class="i-qty" value="<?= e($b['qty']) ?>" inputmode="numeric" placeholder="Jumlah" title="Jumlah dipesan">
      <input name="harga[]" class="i-harga" value="<?= e($b['harga']) ?>" inputmode="numeric" placeholder="Harga" title="Harga beli per unit (Rp)">
      <span class="i-sub">Rp 0</span>
      <button type="button" class="btn kecil hapus i-hapus" title="Hapus baris">&times;</button>
    </div>
  <?php endforeach; ?>
  </div>
  <button type="button" class="btn kecil edit" id="tambah-item"><?= ikon('plus', 14) ?> Tambah produk</button>
  <div class="form-aksi"><button class="btn">Simpan Pengadaan</button><a class="btn abu" href="index.php">Batal</a></div>
</div>
</form>
<script>
(function () {
  var wadah = document.getElementById('daftar-item'), rp = function (n) { return 'Rp ' + n.toLocaleString('id-ID'); };
  function hitung() {
    var total = 0;
    wadah.querySelectorAll('.baris-item').forEach(function (r) {
      var q = parseInt(r.querySelector('.i-qty').value, 10) || 0, h = parseInt(r.querySelector('.i-harga').value, 10) || 0;
      total += q * h; r.querySelector('.i-sub').textContent = rp(q * h);
    });
    document.getElementById('t-total').textContent = rp(total);
  }
  wadah.addEventListener('change', function (e) {   // pilih produk -> isi harga beli terakhir bila harga masih kosong
    if (!e.target.classList.contains('i-sku')) return;
    var r = e.target.closest('.baris-item'), o = e.target.selectedOptions[0], h = r.querySelector('.i-harga');
    if (o && o.dataset.harga && (h.value === '' || h.dataset.auto === '1')) { h.value = o.dataset.harga; h.dataset.auto = '1'; }
  });
  wadah.addEventListener('input', function (e) { if (e.target.classList.contains('i-harga')) e.target.dataset.auto = '0'; });
  document.getElementById('tambah-item').onclick = function () {
    var b = wadah.querySelector('.baris-item').cloneNode(true);
    b.querySelector('.i-sku').value = ''; b.querySelector('.i-qty').value = '1'; b.querySelector('.i-harga').value = '';
    wadah.appendChild(b); hitung();
  };
  wadah.addEventListener('click', function (e) {
    if (e.target.closest('.i-hapus') && wadah.children.length > 1) { e.target.closest('.baris-item').remove(); hitung(); }
  });
  document.addEventListener('input', hitung); document.addEventListener('change', hitung); hitung();
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
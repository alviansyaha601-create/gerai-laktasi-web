<?php
// Buat pesanan baru: header + banyak item. Semua dalam SATU transaksi:
// INSERT pesanan, INSERT detail_pesanan, UPDATE stok produk. Gagal satu = batal semua.
$base = '../'; $judul = 'Pesanan Baru'; $menu_aktif = 'pesanan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_form.php';
require_once __DIR__ . '/../pelanggan/_form.php';

$pelanggan = $pdo->query('SELECT pelanggan_id, pelanggan_nama FROM pelanggan ORDER BY pelanggan_nama')->fetchAll();
$saluran   = $pdo->query('SELECT saluran_id, saluran_nama FROM saluran ORDER BY saluran_nama')->fetchAll();
$produk    = $pdo->query('SELECT sku, produk_nama, harga_jual, jumlah_stok FROM produk ORDER BY produk_nama')->fetchAll();

$v = ['pelanggan_id' => '', 'saluran_id' => '', 'potongan_voucher' => '0', 'pelanggan_nama' => '', 'pelanggan_nomor_hp' => '', 'pelanggan_alamat' => ''];
$baru = false;
$baris = [['sku' => '', 'qty' => '1', 'bonus' => '0']];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $baru = ($_POST['pelanggan_baru'] ?? '') === '1';
    $baris = [];
    foreach (($_POST['sku'] ?? []) as $i => $sku) {
        if ($sku === '') continue;
        $baris[] = ['sku' => $sku, 'qty' => trim($_POST['qty'][$i] ?? '1'), 'bonus' => trim($_POST['bonus'][$i] ?? '0')];
    }
    if (!$baris) $baris = [['sku' => '', 'qty' => '1', 'bonus' => '0']];

    if ($baru) $err += validasi_pelanggan($v);
    elseif ($v['pelanggan_id'] === '') $err['pelanggan_id'] = 'Pilih pelanggan atau tambah pelanggan baru.';
    if ($v['saluran_id'] === '')   $err['saluran_id']   = 'Pilih saluran.';
    if (!ctype_digit($v['potongan_voucher'])) $err['potongan_voucher'] = 'Voucher harus angka bulat >= 0.';

    // gabungkan SKU yang dipilih dua kali
    $item = [];
    foreach ($baris as $b) {
        if (!ctype_digit($b['qty']) || (int)$b['qty'] < 1) { $err['item'] = 'Jumlah barang harus angka >= 1.'; continue; }
        if (!ctype_digit($b['bonus'])) { $err['item'] = 'Bonus harus angka >= 0.'; continue; }
        $item[$b['sku']]['qty']   = ($item[$b['sku']]['qty'] ?? 0) + (int)$b['qty'];
        $item[$b['sku']]['bonus'] = ($item[$b['sku']]['bonus'] ?? 0) + (int)$b['bonus'];
    }
    if (!$item || !array_filter(array_column($baris, 'sku'))) $err['item'] = 'Tambahkan minimal satu produk.';

    if (!$err) {
        try {
            [$id, $total, $idPelanggan] = dalam_transaksi($pdo, function (PDO $pdo) use ($item, $v, $baru) {
                $total = 0; $detail = [];
                foreach ($item as $sku => $x) {
                    // kunci baris produk supaya stok tidak balapan dengan pesanan lain
                    $q = $pdo->prepare('SELECT produk_nama, harga_jual, jumlah_stok FROM produk WHERE sku = ? FOR UPDATE');
                    $q->execute([$sku]); $pr = $q->fetch();
                    if (!$pr) throw new RuntimeException("Produk $sku tidak ditemukan.");
                    if ($pr['jumlah_stok'] < $x['qty']) throw new RuntimeException("Stok {$pr['produk_nama']} tidak cukup (tersisa {$pr['jumlah_stok']}).");
                    $sub = (int)$pr['harga_jual'] * $x['qty']; $total += $sub;
                    $detail[] = [$sku, $x['qty'], (int)$pr['harga_jual'], $sub, $x['bonus'] > 0 ? 'Bonus ' . $x['bonus'] : 'Tidak'];
                }
                $voucher = (int)$v['potongan_voucher'];
                if ($voucher > $total) throw new RuntimeException('Potongan voucher tidak boleh melebihi total pesanan (' . rupiah($total) . ').');

                $idPl = $v['pelanggan_id'];
                if ($baru) {   // pelanggan baru dibuat dalam transaksi yang sama: gagal satu, batal semua
                    $idPl = next_id($pdo, 'pelanggan', 'pelanggan_id', 'PL');
                    $pdo->prepare('INSERT INTO pelanggan VALUES (?,?,?,?)')->execute([$idPl, $v['pelanggan_nama'], $v['pelanggan_nomor_hp'], $v['pelanggan_alamat']]);
                }
                $id = next_id($pdo, 'pesanan', 'pesanan_id', 'PS');
                $pdo->prepare('INSERT INTO pesanan (pesanan_id, total_pesanan, potongan_voucher, pelanggan_id, saluran_id) VALUES (?,?,?,?,?)')
                    ->execute([$id, $total, $voucher, $idPl, $v['saluran_id']]);
                foreach ($detail as [$sku, $qty, $harga, $sub, $bonus]) {
                    $did = next_id($pdo, 'detail_pesanan', 'detail_pesanan_id', 'DP');
                    $pdo->prepare('INSERT INTO detail_pesanan VALUES (?,?,?,?,?,?,?)')->execute([$did, $id, $sku, $qty, $harga, $sub, $bonus]);
                    $pdo->prepare('UPDATE produk SET jumlah_stok = jumlah_stok - ?, tanggal_pembaruan = CURRENT_DATE WHERE sku = ?')->execute([$qty, $sku]);
                }
                return [$id, $total, $idPl];
            });
            flash('ok', "Pesanan $id berhasil dibuat" . ($baru ? " (pelanggan baru $idPelanggan)" : '') . '. Total sebelum voucher ' . rupiah($total) . ((int)$v['potongan_voucher'] > 0 ? ', voucher -' . rupiah((int)$v['potongan_voucher']) : '') . ', total tagihan ' . rupiah($total - (int)$v['potongan_voucher']) . '. Stok produk sudah dikurangi.');
            redirect("detail.php?id=$id");
        } catch (PDOException $e)    { $err['umum'] = db_error_message($e);
        } catch (RuntimeException $e) { $err['umum'] = $e->getMessage(); }
    }
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Pesanan Baru', '<a class="btn abu" href="index.php">Batal</a>');
if (isset($err['umum'])) echo '<div class="alert err">' . e($err['umum']) . '</div>';
?>
<form method="post" class="form-lebar">
<div class="grid g2">
  <div class="card"><h2>Data Pesanan</h2>
    <div class="baris-pelanggan"><label style="margin:0">Pelanggan</label>
      <label class="cek-baru"><input type="checkbox" name="pelanggan_baru" value="1" id="pl-baru" <?= $baru ? 'checked' : '' ?>> Pelanggan baru</label></div>
    <div id="pl-lama">
      <select name="pelanggan_id"><option value="">- pilih pelanggan -</option><?php foreach ($pelanggan as $p): ?><option value="<?= e($p['pelanggan_id']) ?>" <?= $v['pelanggan_id'] === $p['pelanggan_id'] ? 'selected' : '' ?>><?= e($p['pelanggan_id'] . ' · ' . $p['pelanggan_nama']) ?></option><?php endforeach; ?></select>
      <?php if (isset($err['pelanggan_id'])): ?><div class="err-text"><?= e($err['pelanggan_id']) ?></div><?php endif; ?>
    </div>
    <div id="pl-form" class="kotak-form" style="margin-top:10px">
      <?php foreach ([['pelanggan_nama', 'Nama pelanggan'], ['pelanggan_nomor_hp', 'No HP'], ['pelanggan_alamat', 'Alamat']] as [$f, $l]): ?>
        <label><?= e($l) ?></label><input name="<?= e($f) ?>" value="<?= e($v[$f]) ?>">
        <?php if (isset($err[$f])): ?><div class="err-text"><?= e($err[$f]) ?></div><?php endif; ?>
      <?php endforeach; ?>
    </div>
    <label>Saluran penjualan</label>
    <select name="saluran_id"><option value="">- pilih saluran -</option><?php foreach ($saluran as $s): ?><option value="<?= e($s['saluran_id']) ?>" <?= $v['saluran_id'] === $s['saluran_id'] ? 'selected' : '' ?>><?= e($s['saluran_nama']) ?></option><?php endforeach; ?></select>
    <?php if (isset($err['saluran_id'])): ?><div class="err-text"><?= e($err['saluran_id']) ?></div><?php endif; ?>
    <label>Potongan voucher (Rp)</label>
    <input name="potongan_voucher" id="voucher" value="<?= e($v['potongan_voucher']) ?>" inputmode="numeric">
    <?php if (isset($err['potongan_voucher'])): ?><div class="err-text"><?= e($err['potongan_voucher']) ?></div><?php endif; ?>
  </div>
  <div class="card"><h2>Ringkasan</h2>
    <div class="mini"><span>Status pesanan awal</span><b><?= badge('Diproses') ?></b></div>
    <div class="mini"><span>Status pembayaran awal</span><b><?= badge('Belum Terkonfirmasi') ?></b></div>
    <p class="muted" style="margin:10px 0 0">Pembayaran dan pengiriman dicatat setelah pesanan dibuat, lewat tombol di halaman Detail Pesanan.</p>
    <div class="total-box">
      <div><span>Total pesanan</span><b id="t-total">Rp 0</b></div>
      <div><span>Potongan voucher</span><b id="t-voucher">Rp 0</b></div>
      <div class="besar"><span>Yang harus dibayar</span><b id="t-bayar">Rp 0</b></div>
    </div>
  </div>
</div>

<div class="card"><h2>Item Pesanan <small>harga diambil otomatis dari produk, stok dicek saat disimpan</small></h2>
  <?php if (isset($err['item'])): ?><div class="err-text" style="margin-bottom:10px"><?= e($err['item']) ?></div><?php endif; ?>
  <div id="daftar-item">
  <?php foreach ($baris as $b): ?>
    <div class="baris-item">
      <select name="sku[]" class="i-sku"><option value="">- pilih produk -</option>
        <?php foreach ($produk as $pr): ?><option value="<?= e($pr['sku']) ?>" data-harga="<?= (int)$pr['harga_jual'] ?>" data-stok="<?= (int)$pr['jumlah_stok'] ?>" <?= $b['sku'] === $pr['sku'] ? 'selected' : '' ?>><?= e($pr['sku'] . ' · ' . $pr['produk_nama'] . ' · ' . rupiah($pr['harga_jual']) . ' · stok ' . $pr['jumlah_stok']) ?></option><?php endforeach; ?>
      </select>
      <input name="qty[]" class="i-qty" value="<?= e($b['qty']) ?>" inputmode="numeric" placeholder="Jumlah" title="Jumlah">
      <input name="bonus[]" class="i-bonus" value="<?= e($b['bonus']) ?>" inputmode="numeric" placeholder="Bonus" title="Bonus barang (0 = tidak ada)">
      <span class="i-sub">Rp 0</span>
      <button type="button" class="btn kecil hapus i-hapus" title="Hapus baris">&times;</button>
    </div>
  <?php endforeach; ?>
  </div>
  <button type="button" class="btn kecil edit" id="tambah-item"><?= ikon('plus', 14) ?> Tambah produk</button>
  <div class="form-aksi"><button class="btn">Simpan Pesanan</button><a class="btn abu" href="index.php">Batal</a></div>
</div>
</form>
<script>
(function () {
  var cb = document.getElementById('pl-baru');
  function tog() { document.getElementById('pl-lama').style.display = cb.checked ? 'none' : ''; document.getElementById('pl-form').style.display = cb.checked ? '' : 'none'; }
  cb.addEventListener('change', tog); tog();
  var wadah = document.getElementById('daftar-item'), rp = function (n) { return 'Rp ' + n.toLocaleString('id-ID'); };
  function hitung() {
    var total = 0;
    wadah.querySelectorAll('.baris-item').forEach(function (r) {
      var o = r.querySelector('.i-sku').selectedOptions[0], q = parseInt(r.querySelector('.i-qty').value, 10) || 0;
      var sub = o && o.dataset.harga ? parseInt(o.dataset.harga, 10) * q : 0; total += sub;
      r.querySelector('.i-sub').textContent = rp(sub);
    });
    var v = parseInt(document.getElementById('voucher').value, 10) || 0;
    document.getElementById('t-total').textContent = rp(total);
    document.getElementById('t-voucher').textContent = rp(v);
    document.getElementById('t-bayar').textContent = rp(Math.max(total - v, 0));
  }
  document.getElementById('tambah-item').onclick = function () {
    var b = wadah.querySelector('.baris-item').cloneNode(true);
    b.querySelector('.i-sku').value = ''; b.querySelector('.i-qty').value = '1'; b.querySelector('.i-bonus').value = '0';
    wadah.appendChild(b); hitung();
  };
  wadah.addEventListener('click', function (e) {
    if (e.target.closest('.i-hapus') && wadah.children.length > 1) { e.target.closest('.baris-item').remove(); hitung(); }
  });
  document.addEventListener('input', hitung); document.addEventListener('change', hitung); hitung();
})();
</script>
<script>
// Draf pesanan: tersimpan otomatis di browser ini, bisa dipulihkan, dan ada peringatan sebelum meninggalkan halaman.
(function () {
  var KEY = 'gl_draf_pesanan', form = document.querySelector('form.form-lebar'), wadah = document.getElementById('daftar-item');
  var dariServer = <?= $_SERVER['REQUEST_METHOD'] === 'POST' ? 'true' : 'false' ?>, kirim = false, timer = null;
  function simpanan() { try { return window.localStorage; } catch (e) { return null; } }
  function ambil() {
    var data = [];
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.type === 'hidden' || el.type === 'submit' || el.tagName === 'BUTTON') return;
      data.push({ n: el.name, v: el.type === 'checkbox' ? (el.checked ? '1' : '') : el.value });
    });
    return { rows: wadah.children.length, f: data };
  }
  var awal = JSON.stringify(ambil().f);
  function kotor() { return JSON.stringify(ambil().f) !== awal; }
  function simpan() {
    var st = simpanan(); if (!st) return;
    try { if (kotor()) { var d = ambil(); d.t = new Date().toISOString(); st.setItem(KEY, JSON.stringify(d)); } else st.removeItem(KEY); } catch (e) {}
  }
  function tunda() { clearTimeout(timer); timer = setTimeout(simpan, 400); }
  form.addEventListener('input', tunda); form.addEventListener('change', tunda); form.addEventListener('click', tunda);
  form.addEventListener('submit', function () { kirim = true; try { var st = simpanan(); if (st) st.removeItem(KEY); } catch (e) {} });
  window.addEventListener('beforeunload', function (e) { if (!kirim && kotor()) { e.preventDefault(); e.returnValue = ''; } });

  function pulihkan(d) {
    var tambah = document.getElementById('tambah-item');
    while (wadah.children.length < d.rows) tambah.click();
    while (wadah.children.length > d.rows && wadah.children.length > 1) wadah.lastElementChild.remove();
    var hitung = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.type === 'hidden' || el.type === 'submit' || el.tagName === 'BUTTON') return;
      var idx = hitung[el.name] = (hitung[el.name] === undefined ? 0 : hitung[el.name] + 1);
      var cocok = d.f.filter(function (x) { return x.n === el.name; })[idx];
      if (!cocok) return;
      if (el.type === 'checkbox') el.checked = cocok.v === '1'; else el.value = cocok.v;
      el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }
  var st = simpanan(), d = null;
  try { d = st && st.getItem(KEY) ? JSON.parse(st.getItem(KEY)) : null; } catch (e) { d = null; }
  if (d && !dariServer && JSON.stringify(d.f) !== awal) {
    var jam = d.t ? new Date(d.t).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' }) : '';
    var b = document.createElement('div'); b.className = 'alert ok'; b.style.display = 'flex'; b.style.gap = '12px'; b.style.alignItems = 'center'; b.style.flexWrap = 'wrap';
    b.innerHTML = '<span style="flex:1">Ada draf pesanan yang belum disimpan' + (jam ? ' (' + jam + ')' : '') + '.</span><button type="button" class="btn kecil edit" id="draf-pulih">Pulihkan draf</button><button type="button" class="btn kecil abu" id="draf-buang">Buang</button>';
    form.parentNode.insertBefore(b, form);
    document.getElementById('draf-pulih').onclick = function () { pulihkan(d); b.remove(); };
    document.getElementById('draf-buang').onclick = function () { try { st.removeItem(KEY); } catch (e) {} b.remove(); };
  }
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
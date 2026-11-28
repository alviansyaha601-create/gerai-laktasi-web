<?php
// Ajukan klaim manual dari Detail Pengadaan. Supplier, SKU, dan jumlah sudah terisi.
$base = '../'; $judul = 'Ajukan Klaim'; $menu_aktif = 'klaim/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/_form.php';
$id = $_GET['detail'] ?? $_POST['detail'] ?? '';
$st = $pdo->prepare('SELECT d.*, pr.produk_nama, p.tanggal_pengadaan, p.status_penerimaan, s.supplier_nama, s.supplier_id,
        (SELECT klaim_id FROM klaim k WHERE k.detail_pengadaan_id = d.detail_pengadaan_id) AS klaim_id
    FROM detail_pengadaan d JOIN produk pr ON pr.sku = d.sku JOIN pengadaan p ON p.pengadaan_id = d.pengadaan_id JOIN supplier s ON s.supplier_id = p.supplier_id
    WHERE d.detail_pengadaan_id = ?');
$st->execute([$id]); $d = $st->fetch();
if (!$d) { flash('err', 'Item pengadaan tidak ditemukan.'); redirect('../pengadaan/index.php'); }
if ($d['klaim_id']) { flash('err', "Item ini sudah punya klaim ({$d['klaim_id']})."); redirect('../pengadaan/detail.php?id=' . $d['pengadaan_id']); }
$v = ['tanggal_klaim' => date('Y-m-d'), 'jumlah_rusak' => '1', 'alasan_klaim' => '']; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    [$ok, $msg] = klaim_ajukan($pdo, $id, $v['tanggal_klaim'], $v['jumlah_rusak'], $v['alasan_klaim']);
    if ($ok) { flash('ok', $msg); redirect('index.php?cari=' . urlencode($d['pengadaan_id'])); }
    $err = $msg;
}
require __DIR__ . '/../layout/header.php';
judul_halaman('Ajukan Klaim Supplier', '<a class="btn abu" href="../pengadaan/detail.php?id=' . e($d['pengadaan_id']) . '">Kembali</a>');
if ($err !== '') echo '<div class="alert err">' . e($err) . '</div>';
?>
<div class="grid g2">
  <div class="card"><h2>Item Pengadaan</h2>
    <div class="mini"><span>Pengadaan</span><b><a href="../pengadaan/detail.php?id=<?= e($d['pengadaan_id']) ?>"><?= e($d['pengadaan_id']) ?></a> · <?= e($d['status_penerimaan']) ?></b></div>
    <div class="mini"><span>Supplier</span><b><?= e($d['supplier_nama']) ?> (<?= e($d['supplier_id']) ?>)</b></div>
    <div class="mini"><span>Produk</span><b><?= e($d['sku'] . ' · ' . $d['produk_nama']) ?></b></div>
    <div class="mini"><span>Jumlah dipesan</span><b><?= (int)$d['jumlah_barang'] ?></b></div>
  </div>
  <form method="post" class="card"><h2>Data Klaim</h2>
    <input type="hidden" name="detail" value="<?= e($id) ?>">
    <div class="dua-kolom">
      <div><label>Tanggal klaim</label><input type="date" name="tanggal_klaim" value="<?= e($v['tanggal_klaim']) ?>"></div>
      <div><label>Jumlah bermasalah</label><input name="jumlah_rusak" value="<?= e($v['jumlah_rusak']) ?>" inputmode="numeric"></div>
    </div>
    <label>Alasan klaim</label><input name="alasan_klaim" value="<?= e($v['alasan_klaim']) ?>" maxlength="100" placeholder="contoh: Botol pecah saat pengiriman">
    <p class="muted">Respons supplier dipantau lewat status klaim. Barang pengganti masuk stok setelah klaim Selesai.</p>
    <div class="form-aksi"><button class="btn">Ajukan Klaim</button><a class="btn abu" href="../pengadaan/detail.php?id=<?= e($d['pengadaan_id']) ?>">Batal</a></div>
  </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
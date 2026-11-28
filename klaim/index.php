<?php
$base = '../'; $judul = 'Klaim Supplier'; $menu_aktif = 'klaim/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_form.php';
$cari = trim($_GET['cari'] ?? ''); $status = $_GET['status'] ?? '';
$sql = "SELECT k.*, d.pengadaan_id, d.sku, d.jumlah_barang, pr.produk_nama, s.supplier_nama
        FROM klaim k JOIN detail_pengadaan d ON d.detail_pengadaan_id = k.detail_pengadaan_id JOIN produk pr ON pr.sku = d.sku
        JOIN pengadaan p ON p.pengadaan_id = d.pengadaan_id JOIN supplier s ON s.supplier_id = p.supplier_id
        WHERE (k.klaim_id ILIKE :q OR d.pengadaan_id ILIKE :q OR pr.produk_nama ILIKE :q OR s.supplier_nama ILIKE :q)";
$par = [':q' => "%$cari%"];
if (in_array($status, STATUS_KLAIM, true)) { $sql .= ' AND k.status_klaim = :s'; $par[':s'] = $status; }
$st = $pdo->prepare($sql . ' ORDER BY k.klaim_id DESC'); $st->execute($par); $rows = $st->fetchAll();
$tombol = ['Diproses' => 'Proses', 'Disetujui' => 'Setujui', 'Ditolak' => 'Tolak', 'Selesai' => 'Selesai (barang pengganti diterima)'];
judul_halaman('Klaim Supplier');
?>
<div class="card">
  <p class="muted" style="margin-top:0">Klaim dibuat otomatis saat Terima Barang di Pengadaan (ada barang rusak). Alur: Diajukan → Diproses → Disetujui → Selesai. Stok barang pengganti bertambah satu kali saat klaim Selesai.</p>
  <form method="get" class="cari-bar">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari ID klaim, pengadaan, produk, atau supplier">
    <select name="status" style="max-width:170px"><option value="">Semua status</option><?php opsi(STATUS_KLAIM, $status); ?></select>
    <button class="btn"><?= ikon('cari', 16) ?> Cari</button>
    <?php if ($cari !== '' || $status !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?>
  </form>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>ID</th><th>Pengadaan</th><th>Supplier</th><th>Produk</th><th>Tanggal</th><th class="angka">Rusak</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><b><?= e($r['klaim_id']) ?></b></td>
        <td><a href="../pengadaan/detail.php?id=<?= e($r['pengadaan_id']) ?>"><?= e($r['pengadaan_id']) ?></a></td>
        <td><?= e($r['supplier_nama']) ?></td><td><?= e($r['produk_nama']) ?></td>
        <td style="white-space:nowrap"><?= e(date('d-m-Y', strtotime($r['tanggal_klaim']))) ?></td>
        <td class="angka"><?= (int)$r['jumlah_rusak'] ?> / <?= (int)$r['jumlah_barang'] ?></td><td><?= e($r['alasan_klaim']) ?></td><td><?= badge($r['status_klaim']) ?></td>
        <td class="aksi">
          <?php foreach (ALUR_KLAIM[$r['status_klaim']] as $ke): ?>
            <form method="post" action="aksi.php" <?= $ke === 'Selesai' ? 'onsubmit="return confirm(\'Barang pengganti sudah diterima? Stok produk akan bertambah ' . (int)$r['jumlah_rusak'] . ' unit (hanya sekali).\')"' : ($ke === 'Ditolak' ? 'onsubmit="return confirm(\'Tolak klaim ini?\')"' : '') ?>>
              <input type="hidden" name="id" value="<?= e($r['klaim_id']) ?>"><input type="hidden" name="ke" value="<?= e($ke) ?>">
              <button class="btn kecil <?= $ke === 'Ditolak' ? 'hapus' : 'edit' ?>"><?= e($tombol[$ke]) ?></button></form>
          <?php endforeach; if (!ALUR_KLAIM[$r['status_klaim']]): ?><span class="muted">-</span><?php endif; ?></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="kosong">Belum ada klaim.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
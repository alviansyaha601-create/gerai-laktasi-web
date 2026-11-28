<?php
$base = '../'; $judul = 'Retur Pelanggan'; $menu_aktif = 'retur/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_form.php';
$cari = trim($_GET['cari'] ?? ''); $status = $_GET['status'] ?? '';
$sql = "SELECT r.*, d.pesanan_id, d.sku, pr.produk_nama, pl.pelanggan_nama
        FROM retur r JOIN detail_pesanan d ON d.detail_pesanan_id = r.detail_pesanan_id
        JOIN produk pr ON pr.sku = d.sku JOIN pesanan ps ON ps.pesanan_id = d.pesanan_id JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id
        WHERE (r.retur_id ILIKE :q OR d.pesanan_id ILIKE :q OR pr.produk_nama ILIKE :q OR pl.pelanggan_nama ILIKE :q)";
$par = [':q' => "%$cari%"];
if (in_array($status, STATUS_RETUR, true)) { $sql .= ' AND r.status_retur = :s'; $par[':s'] = $status; }
$st = $pdo->prepare($sql . " ORDER BY (r.status_retur = 'Diajukan') DESC, r.retur_id DESC"); $st->execute($par); $rows = $st->fetchAll();
judul_halaman('Retur Pelanggan', '<a class="btn" href="create.php">' . ikon('plus', 16) . ' Ajukan Retur</a>');
?>
<div class="card">
  <form method="get" class="cari-bar">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari ID retur, pesanan, produk, atau pelanggan">
    <select name="status" style="max-width:170px"><option value="">Semua status</option><?php opsi(STATUS_RETUR, $status); ?></select>
    <button class="btn"><?= ikon('cari', 16) ?> Cari</button>
    <?php if ($cari !== '' || $status !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?>
  </form>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>ID</th><th>Pesanan</th><th>Produk</th><th>Pelanggan</th><th>Tanggal</th><th class="angka">Jml</th><th>Alasan</th><th>Kondisi</th><th>Penyelesaian</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $s = $r['status_retur']; ?>
      <tr><td><b><?= e($r['retur_id']) ?></b></td>
        <td><a href="../pesanan/detail.php?id=<?= e($r['pesanan_id']) ?>"><?= e($r['pesanan_id']) ?></a></td>
        <td><?= e($r['produk_nama']) ?></td><td><?= e($r['pelanggan_nama']) ?></td>
        <td style="white-space:nowrap"><?= e(date('d-m-Y', strtotime($r['tanggal_retur']))) ?></td><td class="angka"><?= (int)$r['jumlah_retur'] ?></td>
        <td><?= e($r['alasan_retur']) ?></td>
        <td><?= $s === 'Diajukan' ? '<span class="muted">belum diperiksa</span>' : badge($r['kondisi_barang']) ?></td>
        <td><?= e($r['jenis_penyelesaian']) ?></td><td><?= badge($s) ?></td>
        <td class="aksi">
          <?php if ($s === 'Diajukan'): ?><a class="btn kecil edit" href="periksa.php?id=<?= e($r['retur_id']) ?>">Terima &amp; Periksa</a><?php endif; ?>
          <?php if ($s === 'Disetujui'): ?><form method="post" action="aksi.php" onsubmit="return confirm('Tandai retur <?= e($r['retur_id']) ?> selesai (refund/penggantian sudah diberikan)?')"><input type="hidden" name="id" value="<?= e($r['retur_id']) ?>"><input type="hidden" name="aksi" value="selesai"><button class="btn kecil edit">Selesaikan</button></form><?php endif; ?>
          <?php if (in_array($s, ['Diajukan', 'Ditolak'], true)): ?><form method="post" action="delete.php" onsubmit="return confirm('Hapus retur <?= e($r['retur_id']) ?>?')"><input type="hidden" name="id" value="<?= e($r['retur_id']) ?>"><button class="btn kecil hapus" title="Hapus"><?= ikon('hapus', 14) ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="11" class="kosong">Tidak ada data retur.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
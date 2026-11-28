<?php
$base = '../'; $judul = 'Pengadaan'; $menu_aktif = 'pengadaan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/pengadaan_aksi.php';
require __DIR__ . '/../layout/header.php';
$cari = trim($_GET['cari'] ?? ''); $status = $_GET['status'] ?? '';
$dari = tanggal_ok($_GET['dari'] ?? '', true) ? $_GET['dari'] : ''; $sampai = tanggal_ok($_GET['sampai'] ?? '', true) ? $_GET['sampai'] : '';
$sql = "SELECT p.*, s.supplier_nama, f.forwarder_nama,
        (SELECT COUNT(*) FROM detail_pengadaan d WHERE d.pengadaan_id = p.pengadaan_id) AS jml_item
        FROM pengadaan p JOIN supplier s ON s.supplier_id = p.supplier_id LEFT JOIN forwarder f ON f.forwarder_id = p.forwarder_id
        WHERE (p.pengadaan_id ILIKE :q OR s.supplier_nama ILIKE :q OR f.forwarder_nama ILIKE :q)";
$par = [':q' => "%$cari%"];
if (in_array($status, STATUS_PENGADAAN, true)) { $sql .= ' AND p.status_penerimaan = :s'; $par[':s'] = $status; }
if ($dari !== '') { $sql .= ' AND p.tanggal_pengadaan >= :dari'; $par[':dari'] = $dari; }
if ($sampai !== '') { $sql .= ' AND p.tanggal_pengadaan <= :sampai'; $par[':sampai'] = $sampai; }
$st = $pdo->prepare($sql . ' ORDER BY p.pengadaan_id DESC'); $st->execute($par); $rows = $st->fetchAll();
judul_halaman('Pengadaan', '<a class="btn" href="create.php">' . ikon('plus', 16) . ' Buat Pengadaan</a>');
?>
<div class="card">
  <form method="get" class="cari-bar">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari ID pengadaan, supplier, atau forwarder">
    <select name="status" style="max-width:190px"><option value="">Semua status</option><?php opsi(STATUS_PENGADAAN, $status); ?></select>
    <?php if ($dari !== ''): ?><input type="hidden" name="dari" value="<?= e($dari) ?>"><?php endif; ?><?php if ($sampai !== ''): ?><input type="hidden" name="sampai" value="<?= e($sampai) ?>"><?php endif; ?>
    <button class="btn"><?= ikon('cari', 16) ?> Cari</button><?php if ($cari !== '' || $status !== '' || $dari !== '' || $sampai !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?>
  </form>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>ID</th><th>Tanggal</th><th>Supplier</th><th>Forwarder</th><th class="angka">Item</th><th class="angka">Total</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $belum = in_array($r['status_penerimaan'], ['Dipesan', 'Dalam Pengiriman'], true); ?>
      <tr><td><a href="detail.php?id=<?= e($r['pengadaan_id']) ?>"><b><?= e($r['pengadaan_id']) ?></b></a></td>
        <td style="white-space:nowrap"><?= e(date('d-m-Y', strtotime($r['tanggal_pengadaan']))) ?></td>
        <td><?= e($r['supplier_nama']) ?></td><td><?= e($r['forwarder_nama'] ?? '-') ?></td>
        <td class="angka"><?= (int)$r['jml_item'] ?></td><td class="angka"><?= rupiah($r['total_pengadaan']) ?></td>
        <td><?= badge($r['status_penerimaan']) ?></td>
        <td class="aksi"><a class="btn kecil edit" href="detail.php?id=<?= e($r['pengadaan_id']) ?>"><?= $belum ? 'Terima' : 'Detail' ?></a>
          <?php if ($belum): ?><form method="post" action="delete.php" onsubmit="return confirm('Hapus pengadaan <?= e($r['pengadaan_id']) ?>?')"><input type="hidden" name="id" value="<?= e($r['pengadaan_id']) ?>"><button class="btn kecil hapus" title="Hapus"><?= ikon('hapus', 14) ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="kosong">Belum ada pengadaan.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
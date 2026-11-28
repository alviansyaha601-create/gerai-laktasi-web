<?php
$base = '../'; $judul = 'Supplier'; $menu_aktif = 'supplier/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
$cari = trim($_GET['cari'] ?? ''); $jenis = $_GET['jenis'] ?? '';
$sql = "SELECT s.*, dn.kota, dn.npwp, ln.negara, ln.mata_uang,
        CASE WHEN dn.supplier_id IS NOT NULL THEN 'Dalam Negeri' ELSE 'Luar Negeri' END AS jenis,
        (SELECT COUNT(*) FROM pengadaan p WHERE p.supplier_id = s.supplier_id) AS jml
        FROM supplier s LEFT JOIN dalam_negeri dn ON dn.supplier_id = s.supplier_id LEFT JOIN luar_negeri ln ON ln.supplier_id = s.supplier_id
        WHERE (s.supplier_nama ILIKE :q OR s.supplier_id ILIKE :q OR s.supplier_kontak LIKE :q)";
$par = [':q' => "%$cari%"];
if ($jenis === 'Dalam Negeri') $sql .= ' AND dn.supplier_id IS NOT NULL';
if ($jenis === 'Luar Negeri') $sql .= ' AND ln.supplier_id IS NOT NULL';
$st = $pdo->prepare($sql . ' ORDER BY s.supplier_id'); $st->execute($par); $rows = $st->fetchAll();
judul_halaman('Supplier', '<a class="btn" href="create.php">' . ikon('plus', 16) . ' Tambah Supplier</a>');
?>
<div class="card">
  <form method="get" class="cari-bar">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, kontak, atau ID">
    <select name="jenis" style="max-width:170px"><option value="">Semua jenis</option><?php opsi(['Dalam Negeri', 'Luar Negeri'], $jenis); ?></select>
    <button class="btn"><?= ikon('cari', 16) ?> Cari</button><?php if ($cari !== '' || $jenis !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?>
  </form>
  <div class="tabel-scroll"><table class="tabel">
    <thead><tr><th>ID</th><th>Nama</th><th>Kontak</th><th>Jenis</th><th>Kota / Negara</th><th>NPWP / Mata uang</th><th class="angka">Pengadaan</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $dn = $r['jenis'] === 'Dalam Negeri'; ?>
      <tr><td><b><?= e($r['supplier_id']) ?></b></td><td><?= e($r['supplier_nama']) ?></td><td><?= e($r['supplier_kontak']) ?></td>
        <td><?= e($r['jenis']) ?></td><td><?= e($dn ? $r['kota'] : $r['negara']) ?></td><td><?= e($dn ? $r['npwp'] : $r['mata_uang']) ?></td><td class="angka"><?= (int)$r['jml'] ?></td>
        <td class="aksi"><a class="btn kecil edit" href="edit.php?id=<?= e($r['supplier_id']) ?>" title="Edit"><?= ikon('edit', 14) ?></a>
          <form method="post" action="delete.php" onsubmit="return confirm('Hapus supplier <?= e($r['supplier_nama']) ?>?')"><input type="hidden" name="id" value="<?= e($r['supplier_id']) ?>"><button class="btn kecil hapus" title="Hapus"><?= ikon('hapus', 14) ?></button></form></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="kosong">Tidak ada data.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
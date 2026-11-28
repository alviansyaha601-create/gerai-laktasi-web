<?php
$base = '../'; $judul = 'Forwarder'; $menu_aktif = 'forwarder/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
$cari = trim($_GET['cari'] ?? '');
$st = $pdo->prepare('SELECT f.*, (SELECT COUNT(*) FROM pengadaan p WHERE p.forwarder_id = f.forwarder_id) AS jml FROM forwarder f
    WHERE forwarder_nama ILIKE :q OR forwarder_kontak LIKE :q OR forwarder_id ILIKE :q ORDER BY forwarder_id');
$st->execute([':q' => "%$cari%"]); $rows = $st->fetchAll();
judul_halaman('Forwarder', '<a class="btn" href="create.php">' . ikon('plus', 16) . ' Tambah Forwarder</a>');
?>
<div class="card">
  <form method="get" class="cari-bar"><input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, kontak, atau ID"><button class="btn"><?= ikon('cari', 16) ?> Cari</button><?php if ($cari !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?></form>
  <div class="tabel-scroll"><table class="tabel">
    <thead><tr><th>ID</th><th>Nama</th><th>Kontak</th><th class="angka">Pengadaan</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><b><?= e($r['forwarder_id']) ?></b></td><td><?= e($r['forwarder_nama']) ?></td><td><?= e($r['forwarder_kontak']) ?></td><td class="angka"><?= (int)$r['jml'] ?></td>
        <td class="aksi"><a class="btn kecil edit" href="edit.php?id=<?= e($r['forwarder_id']) ?>" title="Edit"><?= ikon('edit', 14) ?></a>
          <form method="post" action="delete.php" onsubmit="return confirm('Hapus forwarder <?= e($r['forwarder_nama']) ?>?')"><input type="hidden" name="id" value="<?= e($r['forwarder_id']) ?>"><button class="btn kecil hapus" title="Hapus"><?= ikon('hapus', 14) ?></button></form></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="kosong">Tidak ada data.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
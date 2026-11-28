<?php
// REFERENSI POLA CRUD: modul lain (produk, pesanan, pengiriman) meniru struktur file di folder ini.
$base = '../'; $judul = 'Pelanggan'; $menu_aktif = 'pelanggan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
$cari = trim($_GET['cari'] ?? '');
$st = $pdo->prepare('SELECT * FROM pelanggan WHERE pelanggan_nama ILIKE :q OR pelanggan_nomor_hp LIKE :q OR pelanggan_id ILIKE :q ORDER BY pelanggan_id');
$st->execute([':q' => "%$cari%"]);
$rows = $st->fetchAll();
judul_halaman('Pelanggan', '<a class="btn" href="create.php">' . ikon('plus', 16) . ' Tambah Pelanggan</a>');
?>
<div class="card">
  <form method="get" class="cari-bar"><input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, no HP, atau ID"><button class="btn"><?= ikon('cari', 16) ?> Cari</button><?php if ($cari !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?></form>
  <div class="tabel-scroll"><table class="tabel">
    <thead><tr><th>ID</th><th>Nama</th><th>No HP</th><th>Alamat</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><b><?= e($r['pelanggan_id']) ?></b></td><td><a href="detail.php?id=<?= e($r['pelanggan_id']) ?>"><?= e($r['pelanggan_nama']) ?></a></td><td><?= e($r['pelanggan_nomor_hp']) ?></td><td><?= e($r['pelanggan_alamat']) ?></td>
        <td class="aksi"><a class="btn kecil edit" href="detail.php?id=<?= e($r['pelanggan_id']) ?>">Riwayat</a> <a class="btn kecil edit" href="edit.php?id=<?= e($r['pelanggan_id']) ?>"><?= ikon('edit', 14) ?> Edit</a>
          <form method="post" action="delete.php" onsubmit="return confirm('Hapus pelanggan <?= e($r['pelanggan_nama']) ?>?')"><input type="hidden" name="id" value="<?= e($r['pelanggan_id']) ?>"><button class="btn kecil hapus"><?= ikon('hapus', 14) ?> Hapus</button></form></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="kosong">Tidak ada data.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
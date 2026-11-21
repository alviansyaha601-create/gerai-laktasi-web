<?php
// Daftar pesanan + filter status + pencarian.
$base = '../'; $judul = 'Pesanan'; $menu_aktif = 'pesanan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_form.php';
$cari = trim($_GET['cari'] ?? ''); $status = $_GET['status'] ?? '';
$sql = "SELECT ps.*, pl.pelanggan_nama, sl.saluran_nama FROM pesanan ps
        JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id JOIN saluran sl ON sl.saluran_id = ps.saluran_id
        WHERE (ps.pesanan_id ILIKE :q OR pl.pelanggan_nama ILIKE :q)";
$par = [':q' => "%$cari%"];
if (in_array($status, STATUS_PESANAN, true)) { $sql .= ' AND ps.status_pesanan = :s'; $par[':s'] = $status; }
$st = $pdo->prepare($sql . ' ORDER BY ps.waktu_pesanan DESC, ps.pesanan_id DESC'); $st->execute($par);
$rows = $st->fetchAll();
judul_halaman('Pesanan', '<a class="btn" href="create.php">' . ikon('plus', 16) . ' Pesanan Baru</a>');
?>
<div class="card">
  <form method="get" class="cari-bar">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari ID pesanan atau nama pelanggan">
    <select name="status" style="max-width:180px"><option value="">Semua status</option><?php foreach (STATUS_PESANAN as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <button class="btn"><?= ikon('cari', 16) ?> Cari</button>
    <?php if ($cari !== '' || $status !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?>
  </form>
  <div class="tabel-scroll"><table class="tabel">
    <thead><tr><th>ID</th><th>Waktu</th><th>Pelanggan</th><th>Saluran</th><th class="angka">Total</th><th class="angka">Dibayar</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><b><a href="detail.php?id=<?= e($r['pesanan_id']) ?>"><?= e($r['pesanan_id']) ?></a></b></td>
        <td><?= e(date('d-m-Y H:i', strtotime($r['waktu_pesanan']))) ?></td>
        <td><?= e($r['pelanggan_nama']) ?></td><td><?= e($r['saluran_nama']) ?></td>
        <td class="angka"><?= rupiah($r['total_pesanan']) ?></td>
        <td class="angka"><?= $r['jumlah_pembayaran'] === null ? '-' : rupiah($r['jumlah_pembayaran']) ?></td>
        <td><?= badge($r['status_pesanan']) ?></td><td><?= badge($r['status_pembayaran']) ?></td>
        <td class="aksi">
          <a class="btn kecil edit" href="detail.php?id=<?= e($r['pesanan_id']) ?>">Detail</a>
          <a class="btn kecil edit" href="edit.php?id=<?= e($r['pesanan_id']) ?>"><?= ikon('edit', 14) ?> Edit</a>
          <form method="post" action="delete.php" onsubmit="return confirm('Hapus pesanan <?= e($r['pesanan_id']) ?>? Stok produk akan dikembalikan.')"><input type="hidden" name="id" value="<?= e($r['pesanan_id']) ?>"><button class="btn kecil hapus"><?= ikon('hapus', 14) ?> Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="kosong">Tidak ada pesanan.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
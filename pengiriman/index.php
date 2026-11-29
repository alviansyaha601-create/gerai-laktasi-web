<?php
$base = '../'; $judul = 'Pengiriman'; $menu_aktif = 'pengiriman/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/_form.php';
$cari = trim($_GET['cari'] ?? ''); $status = $_GET['status'] ?? '';
$sql = "SELECT pg.*, COALESCE(string_agg(ps.pesanan_id, ',' ORDER BY ps.pesanan_id), '') AS pesanan_terkait,
        COALESCE(string_agg(ps.pesanan_id, ',' ORDER BY ps.pesanan_id) FILTER (WHERE ps.status_pesanan = 'Dikirim'), '') AS pesanan_dikirim
        FROM pengiriman pg LEFT JOIN pesanan ps ON ps.pengiriman_id = pg.pengiriman_id
        WHERE (pg.nomor_resi ILIKE :q OR pg.nama_ekspedisi ILIKE :q OR pg.pengiriman_id ILIKE :q)";
$par = [':q' => "%$cari%"];
if (in_array($status, STATUS_KIRIM, true)) { $sql .= ' AND pg.status_pengiriman = :s'; $par[':s'] = $status; }
$st = $pdo->prepare($sql . ' GROUP BY pg.pengiriman_id ORDER BY pg.pengiriman_id'); $st->execute($par); $rows = $st->fetchAll();
judul_halaman('Pengiriman');
?>
<div class="card">
  <p class="muted" style="margin:0 0 12px">Pengiriman dibuat dari <b>Detail Pesanan</b> lewat tombol Serahkan ke Kurir. Di sini statusnya diperbarui lewat dropdown.</p>
  <form method="get" class="cari-bar">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari resi, ekspedisi, atau ID">
    <select name="status" style="max-width:190px"><option value="">Semua status</option><?php foreach (STATUS_KIRIM as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <button class="btn"><?= ikon('cari', 16) ?> Cari</button>
    <?php if ($cari !== '' || $status !== ''): ?><a class="btn abu" href="index.php">Reset</a><?php endif; ?>
  </form>
  <div class="tabel-scroll"><table class="tabel rapat">
    <thead><tr><th>ID</th><th>Nomor resi</th><th>Ekspedisi</th><th>Tanggal kirim</th><th>Status</th><th>Pesanan</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><b><?= e($r['pengiriman_id']) ?></b></td><td><?= e($r['nomor_resi']) ?></td><td><?= e($r['nama_ekspedisi']) ?></td>
        <td><?= e(date('d-m-Y', strtotime($r['tanggal_kirim']))) ?></td><td><form method="post" action="status.php" class="form-status"><input type="hidden" name="id" value="<?= e($r['pengiriman_id']) ?>"><input type="hidden" name="selesaikan" value="0">
          <select name="status" class="pilih-status <?= $r['status_pengiriman'] === 'Terkirim' ? 'ok' : ($r['status_pengiriman'] === 'Gagal' ? 'bad' : 'warn') ?>" title="Status hanya bisa maju"
            onchange="<?= e("if(this.value==='Terkirim'&&" . json_encode($r['pesanan_dikirim']) . "!==''&&confirm('Pesanan " . str_replace(',', ', ', $r['pesanan_dikirim']) . " ikut ditandai Selesai?\\nOK = ya, Batal = hanya ubah status pengiriman'))this.form.selesaikan.value='1';this.form.submit()") ?>">
            <?php foreach (array_merge([$r['status_pengiriman']], ALUR_KIRIM[$r['status_pengiriman']]) as $sk): ?><option <?= $r['status_pengiriman'] === $sk ? 'selected' : '' ?>><?= e($sk) ?></option><?php endforeach; ?>
          </select></form></td><td><?php if ($r['pesanan_terkait'] === ''): ?>-<?php else: foreach (explode(',', $r['pesanan_terkait']) as $i => $ps): ?><?= $i ? ', ' : '' ?><a href="../pesanan/detail.php?id=<?= e($ps) ?>"><b><?= e($ps) ?></b></a><?php endforeach; endif; ?></td>
        <td class="aksi"><form method="post" action="delete.php" onsubmit="return confirm('Hapus pengiriman <?= e($r['pengiriman_id']) ?>?')"><input type="hidden" name="id" value="<?= e($r['pengiriman_id']) ?>"><button class="btn kecil hapus"><?= ikon('hapus', 14) ?> Hapus</button></form></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="kosong">Tidak ada data.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
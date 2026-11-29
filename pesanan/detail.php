<?php
// Rincian satu pesanan: info, item (detail_pesanan), pembayaran, pengiriman.
$base = '../'; $judul = 'Detail Pesanan'; $menu_aktif = 'pesanan/index.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_form.php';
require_once __DIR__ . '/../pengiriman/_form.php';
$id = $_GET['id'] ?? '';
$st = $pdo->prepare('SELECT ps.*, pl.pelanggan_nama, pl.pelanggan_nomor_hp, pl.pelanggan_alamat, sl.saluran_nama,
        pg.nomor_resi, pg.nama_ekspedisi, pg.tanggal_kirim, pg.status_pengiriman
    FROM pesanan ps JOIN pelanggan pl ON pl.pelanggan_id = ps.pelanggan_id JOIN saluran sl ON sl.saluran_id = ps.saluran_id
    LEFT JOIN pengiriman pg ON pg.pengiriman_id = ps.pengiriman_id WHERE ps.pesanan_id = ?');
$st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('index.php'); }
$it = $pdo->prepare('SELECT d.*, pr.produk_nama, r.retur_id, r.status_retur FROM detail_pesanan d JOIN produk pr ON pr.sku = d.sku LEFT JOIN retur r ON r.detail_pesanan_id = d.detail_pesanan_id WHERE d.pesanan_id = ? ORDER BY d.detail_pesanan_id');
$it->execute([$id]); $items = $it->fetchAll();
$tagihan = tagihan($p); $terbayar = dibayar($p); $sisa = $p['status_pesanan'] === 'Dibatalkan' ? 0 : $tagihan - $terbayar;
$bisaDibayar = $p['status_pesanan'] !== 'Dibatalkan' && $p['status_pembayaran'] !== 'Lunas';
// Pengiriman yang boleh dipakai: belum dipakai pelanggan lain, dan belum berakhir (Terkirim/Gagal).
$pg = $pdo->prepare("SELECT pg.* FROM pengiriman pg WHERE pg.status_pengiriman IN ('Dikemas','Dalam Perjalanan')
    AND NOT EXISTS (SELECT 1 FROM pesanan o WHERE o.pengiriman_id = pg.pengiriman_id AND o.pelanggan_id <> ?) ORDER BY pg.pengiriman_id");
$pg->execute([$p['pelanggan_id']]); $pengirimanAda = $pg->fetchAll();
require __DIR__ . '/../layout/header.php';
judul_halaman('Pesanan ' . $p['pesanan_id'], '<a class="btn" href="edit.php?id=' . e($p['pesanan_id']) . '">' . ikon('edit', 16) . ' Edit</a><a class="btn abu" href="index.php">Kembali</a>');
?>
<div class="grid g2">
  <div class="card"><h2>Informasi Pesanan</h2>
    <div class="mini"><span>Waktu pesanan</span><b><?= e(date('d-m-Y H:i', strtotime($p['waktu_pesanan']))) ?></b></div>
    <div class="mini"><span>Status pesanan</span><b><?= badge($p['status_pesanan']) ?></b></div>
    <div class="mini"><span>Saluran</span><b><?= e($p['saluran_nama']) ?></b></div>
    <div class="mini"><span>Pelanggan</span><b><?= e($p['pelanggan_nama']) ?> (<?= e($p['pelanggan_id']) ?>)</b></div>
    <div class="mini"><span>No HP</span><b><?= e($p['pelanggan_nomor_hp']) ?></b></div>
    <div class="mini"><span>Alamat</span><b style="text-align:right"><?= e($p['pelanggan_alamat']) ?></b></div>
  </div>
  <div class="card"><h2>Pembayaran &amp; Pengiriman</h2>
    <div class="mini"><span>Total pesanan</span><b><?= rupiah($p['total_pesanan']) ?></b></div>
    <div class="mini"><span>Potongan voucher</span><b><?= rupiah($p['potongan_voucher']) ?></b></div>
    <div class="mini"><span>Tagihan</span><b><?= rupiah($tagihan) ?></b></div>
    <div class="mini"><span>Status pembayaran</span><b><?= badge($p['status_pembayaran']) ?></b></div>
    <div class="mini"><span>Metode / tanggal</span><b><?= e($p['metode_pembayaran'] ?? '-') ?> · <?= $p['tanggal_pembayaran'] ? e(date('d-m-Y', strtotime($p['tanggal_pembayaran']))) : '-' ?></b></div>
    <div class="mini"><span>Pengiriman</span><b><?= $p['pengiriman_id'] ? e("{$p['nama_ekspedisi']} · {$p['nomor_resi']}") . ' ' . badge($p['status_pengiriman']) : 'Belum ada' ?></b></div>
  </div>
</div>
<?php
$langkah = ['Diproses', 'Dikemas', 'Dikirim', 'Selesai']; $idx = array_search($p['status_pesanan'], $langkah, true);
$lama = $_SESSION['bayar_old'][$p['pesanan_id']] ?? null; unset($_SESSION['bayar_old'][$p['pesanan_id']]);   // isian terakhir bila konfirmasi gagal
$f = function (string $aksi, string $label, string $kelas = '', string $konfirmasi = '') use ($p) {
    return '<form method="post" action="aksi.php" class="form-aksi-kecil"' . ($konfirmasi ? ' onsubmit="return confirm(\'' . e($konfirmasi) . '\')"' : '') . '><input type="hidden" name="id" value="' . e($p['pesanan_id']) . '"><input type="hidden" name="aksi" value="' . e($aksi) . '"><button class="btn ' . $kelas . '">' . e($label) . '</button></form>';
};
?>
<div class="card" id="aksi"><h2>Alur Pesanan</h2>
  <?php if ($p['status_pesanan'] === 'Dibatalkan'): ?>
    <p class="muted" style="margin:0">Pesanan ini dibatalkan. Stok produk sudah dikembalikan.</p>
  <?php else: ?>
  <div class="alur"><?php foreach ($langkah as $i => $l): ?><div class="langkah <?= $i < $idx ? 'selesai' : ($i === $idx ? 'aktif' : '') ?>"><i><?= $i < $idx ? '&#10003;' : $i + 1 ?></i><span><?= e($l) ?></span></div><?php endforeach; ?></div>
  <div class="aksi-baris">
    <?php if ($p['status_pesanan'] === 'Diproses'): ?>
      <?= $f('dikemas', 'Tandai Dikemas') ?><?= $f('batal', 'Batalkan Pesanan', 'bahaya', 'Batalkan pesanan ' . $p['pesanan_id'] . '? Stok produk akan dikembalikan.') ?>
    <?php elseif ($p['status_pesanan'] === 'Dikemas' && !$p['pengiriman_id']): ?>
      <?= $f('serah', 'Serah Langsung (ambil sendiri)', 'abu', 'Konfirmasi pesanan ' . $p['pesanan_id'] . ' sudah diserahkan langsung ke pelanggan?') ?>
      <?= $f('batal', 'Batalkan Pesanan', 'bahaya', 'Batalkan pesanan ' . $p['pesanan_id'] . '? Stok produk akan dikembalikan.') ?>
    <?php elseif ($p['status_pesanan'] === 'Dikirim'): ?>
      <?php if ($p['status_pengiriman'] === 'Terkirim'): ?><?= $f('selesai', 'Tandai Selesai') ?>
      <?php elseif ($p['status_pengiriman'] === 'Gagal'): ?><span class="muted">Pengiriman berstatus <b>Gagal</b>. Kirim ulang dulu lewat menu Pengiriman (ubah ke Dalam Perjalanan).</span>
      <?php else: ?><?= $f('terima', 'Konfirmasi Diterima Pelanggan', '', 'Paket pesanan ' . $p['pesanan_id'] . ' sudah diterima pelanggan? Status pengiriman jadi Terkirim dan pesanan jadi Selesai.') ?>
        <span class="muted">Sekali klik: pengiriman Terkirim + pesanan Selesai.</span><?php endif; ?>
    <?php elseif ($p['status_pesanan'] === 'Selesai'): ?><span class="muted">Pesanan selesai.</span>
    <?php endif; ?>
  </div>
  <?php if ($p['status_pesanan'] === 'Dikemas' && !$p['pengiriman_id']): ?>
  <form method="post" action="aksi.php" class="kotak-form" id="form-kirim">
    <h3>Serahkan ke Kurir</h3>
    <input type="hidden" name="id" value="<?= e($p['pesanan_id']) ?>"><input type="hidden" name="aksi" value="kirim">
    <label>Pengiriman</label>
    <select name="pengiriman_pilih" id="pg-pilih"><option value="">+ Buat pengiriman baru</option>
      <?php foreach ($pengirimanAda as $g): ?><option value="<?= e($g['pengiriman_id']) ?>"><?= e("{$g['pengiriman_id']} · {$g['nama_ekspedisi']} · {$g['nomor_resi']} ({$g['status_pengiriman']})") ?></option><?php endforeach; ?></select>
    <div id="pg-baru">
      <div class="dua-kolom">
        <div><label>Ekspedisi / kurir</label><select name="nama_ekspedisi"><?php foreach (EKSPEDISI as $x): ?><option><?= e($x) ?></option><?php endforeach; ?></select></div>
        <div><label>Tanggal kirim</label><input type="date" name="tanggal_kirim" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      </div>
      <label>Nomor resi</label><input name="nomor_resi" maxlength="30" placeholder="Contoh: JP3456789012">
    </div>
    <p class="muted" style="margin:10px 0 0">Sekali simpan: pengiriman dibuat (status Dalam Perjalanan) dan pesanan menjadi <b>Dikirim</b>.</p>
    <div class="form-aksi"><button class="btn">Serahkan ke Kurir</button></div>
  </form>
  <script>(function(){var s=document.getElementById('pg-pilih'),b=document.getElementById('pg-baru');function t(){b.style.display=s.value===''?'':'none';}document.addEventListener('change',function(e){if(e.target===s)t();});t();})();</script>
  <?php endif; ?>
  <?php endif; ?>
</div>

<div class="card" id="bayar"><h2>Pembayaran</h2>
  <div class="ringkas-bayar">
    <div><span>Tagihan</span><b><?= rupiah($tagihan) ?></b></div>
    <div><span>Terkonfirmasi</span><b class="ok-teks"><?= rupiah($terbayar) ?></b></div>
    <div><span>Sisa tagihan</span><b class="<?= $sisa > 0 ? 'merah-teks' : '' ?>"><?= rupiah($sisa) ?></b></div>
  </div>
  <?php if ($bisaDibayar): ?>
  <form method="post" action="aksi.php" class="kotak-form">
    <h3>Konfirmasi Pembayaran</h3>
    <input type="hidden" name="id" value="<?= e($p['pesanan_id']) ?>"><input type="hidden" name="aksi" value="bayar">
    <div class="dua-kolom">
      <div><label>Nominal aktual (Rp)</label><input name="nominal" value="<?= e($lama['nominal'] ?? (int)$tagihan) ?>" inputmode="numeric"></div>
      <div><label>Metode pembayaran</label><select name="metode"><?php foreach (METODE_BAYAR as $m): ?><option <?= ($lama['metode'] ?? $p['metode_pembayaran'] ?? '') === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
    </div>
    <label>Tanggal pembayaran</label><input type="date" name="tanggal" value="<?= e($lama['tanggal'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>">
    <p class="muted" style="margin:10px 0 0">Nominal harus sama dengan tagihan. Pembayaran sebagian belum didukung oleh struktur data.</p>
    <div class="form-aksi"><button class="btn">Konfirmasi Lunas</button>
      <?php if ($p['status_pembayaran'] !== 'Gagal'): ?><button class="btn abu" form="form-gagal">Tandai Gagal</button><?php endif; ?></div>
  </form>
  <?php if ($p['status_pembayaran'] !== 'Gagal'): ?><form id="form-gagal" method="post" action="aksi.php" onsubmit="return confirm('Tandai pembayaran pesanan ini Gagal?')"><input type="hidden" name="id" value="<?= e($p['pesanan_id']) ?>"><input type="hidden" name="aksi" value="gagal"></form><?php endif; ?>
  <?php elseif ($p['status_pembayaran'] === 'Lunas'): ?><p class="muted" style="margin:12px 0 0">Pembayaran sudah terkonfirmasi Lunas.</p>
  <?php endif; ?>
</div>
<div class="card"><h2>Item Pesanan</h2>
  <div class="tabel-scroll"><table class="tabel">
    <thead><tr><th>ID Detail</th><th>SKU</th><th>Produk</th><th class="angka">Jumlah</th><th class="angka">Harga satuan</th><th class="angka">Subtotal</th><th>Bonus</th><th>Retur</th></tr></thead>
    <tbody>
    <?php foreach ($items as $d): ?>
      <tr><td><b><?= e($d['detail_pesanan_id']) ?></b></td><td><?= e($d['sku']) ?></td><td><?= e($d['produk_nama']) ?></td>
        <td class="angka"><?= (int)$d['jumlah_barang'] ?></td><td class="angka"><?= rupiah($d['harga_satuan']) ?></td><td class="angka"><?= rupiah($d['subtotal']) ?></td><td><?= e($d['bonus_barang']) ?></td>
        <td><?php if ($d['retur_id']): ?><a href="../retur/index.php?cari=<?= e($d['retur_id']) ?>"><?= e($d['retur_id']) ?></a> <?= badge($d['status_retur']) ?>
          <?php elseif (in_array($p['status_pesanan'], ['Dikirim', 'Selesai'], true)): ?><a class="btn kecil edit" href="../retur/create.php?detail=<?= e($d['detail_pesanan_id']) ?>">Ajukan Retur</a>
          <?php else: ?><span class="muted">-</span><?php endif; ?></td></tr>
    <?php endforeach; if (!$items): ?><tr><td colspan="8" class="kosong">Belum ada item.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
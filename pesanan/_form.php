<?php
// Bagian bersama create.php dan edit.php: pilihan, validasi, dan kolom pembayaran.
// Aturan sama dengan CHECK di tabel pesanan (Fase 3).
const METODE_BAYAR = ['ShopeePay', 'TikTok Pay', 'Transfer BCA', 'QRIS'];
const STATUS_BAYAR = ['Lunas', 'Belum Terkonfirmasi', 'Gagal'];
const STATUS_PESANAN = ['Diproses', 'Dikemas', 'Dikirim', 'Selesai', 'Dibatalkan'];

// Alur status pesanan: Diproses -> Dikemas -> Dikirim -> Selesai. Dibatalkan hanya sebelum dikirim.
// Mengembalikan status yang boleh dipilih dari status sekarang (tidak boleh loncat atau mundur).
function status_boleh(string $sekarang): array {
    $alur = ['Diproses', 'Dikemas', 'Dikirim', 'Selesai'];
    if ($sekarang === 'Dibatalkan') return ['Dibatalkan'];
    $i = array_search($sekarang, $alur, true);
    if ($i === false) return [$sekarang];
    $o = [$sekarang];
    if (isset($alur[$i + 1])) $o[] = $alur[$i + 1];
    if ($i <= 1) $o[] = 'Dibatalkan';
    return $o;
}

function validasi_pembayaran(array $in): array {
    $err = [];
    if (!in_array($in['status_pembayaran'], STATUS_BAYAR, true)) $err['status_pembayaran'] = 'Status pembayaran tidak valid.';
    if ($in['tanggal_pembayaran'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['tanggal_pembayaran'])) $err['tanggal_pembayaran'] = 'Format tanggal tidak valid.';
    if ($in['status_pembayaran'] === 'Lunas') {
        if ($in['tanggal_pembayaran'] === '') $err['tanggal_pembayaran'] = 'Status Lunas wajib punya tanggal pembayaran.';
        if ($in['metode_pembayaran'] === '')  $err['metode_pembayaran']  = 'Status Lunas wajib punya metode pembayaran.';
    }
    return $err;
}

// jumlah_pembayaran = total - voucher bila ada data pembayaran, selain itu NULL (CHECK di database).
function jumlah_bayar(array $in, int $total, int $voucher) {
    $ada = $in['status_pembayaran'] === 'Lunas' || $in['tanggal_pembayaran'] !== '' || $in['metode_pembayaran'] !== '';
    return $ada ? $total - $voucher : null;
}

function bagian_pembayaran(array $v, array $err): void { ?>
  <label>Status pembayaran</label>
  <select name="status_pembayaran"><?php foreach (STATUS_BAYAR as $s): ?><option <?= ($v['status_pembayaran'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
  <?php if (isset($err['status_pembayaran'])): ?><div class="err-text"><?= e($err['status_pembayaran']) ?></div><?php endif; ?>
  <div class="dua-kolom">
    <div><label>Tanggal pembayaran</label><input type="date" name="tanggal_pembayaran" value="<?= e($v['tanggal_pembayaran'] ?? '') ?>">
      <?php if (isset($err['tanggal_pembayaran'])): ?><div class="err-text"><?= e($err['tanggal_pembayaran']) ?></div><?php endif; ?></div>
    <div><label>Metode pembayaran</label>
      <select name="metode_pembayaran"><option value="">-</option><?php foreach (METODE_BAYAR as $m): ?><option <?= ($v['metode_pembayaran'] ?? '') === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select>
      <?php if (isset($err['metode_pembayaran'])): ?><div class="err-text"><?= e($err['metode_pembayaran']) ?></div><?php endif; ?></div>
  </div>
<?php }

function opsi_pengiriman(PDO $pdo, ?string $dipilih): void {
    echo '<option value="">- belum ada pengiriman -</option>';
    foreach ($pdo->query('SELECT pengiriman_id, nama_ekspedisi, nomor_resi, status_pengiriman FROM pengiriman ORDER BY pengiriman_id') as $p) {
        $sel = $dipilih === $p['pengiriman_id'] ? 'selected' : '';
        echo '<option value="' . e($p['pengiriman_id']) . '" ' . $sel . '>' . e("{$p['pengiriman_id']} · {$p['nama_ekspedisi']} · {$p['nomor_resi']}") . '</option>';
    }
}
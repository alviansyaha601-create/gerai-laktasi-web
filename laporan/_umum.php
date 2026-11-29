<?php
// Bagian bersama halaman Laporan: tab, filter periode, dan helper link.
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/riwayat_stok.php';

const TAB_LAPORAN = ['index.php' => 'Penjualan', 'pembayaran.php' => 'Pembayaran', 'persediaan.php' => 'Persediaan', 'pengadaan.php' => 'Pengadaan'];

// Query string periode untuk tautan ke halaman lain.
function qs_periode(string $dari, string $sampai, array $tambah = []): string {
    return '?' . http_build_query(array_merge(['dari' => $dari, 'sampai' => $sampai], $tambah));
}
function tab_laporan(string $aktif, string $dari, string $sampai): void {
    echo '<div class="aksi-baris" style="margin-bottom:14px;flex-wrap:wrap">';
    foreach (TAB_LAPORAN as $f => $l) echo '<a class="btn ' . ($f === $aktif ? '' : 'abu') . '" href="' . $f . qs_periode($dari, $sampai) . '">' . e($l) . '</a>';
    echo '</div>';
}
function filter_periode(string $dari, string $sampai, string $ket = '', string $label = 'Periode'): void { ?>
<form method="get" class="cari-bar">
  <label style="margin:0;align-self:center"><?= e($label) ?></label>
  <input type="date" name="dari" value="<?= e($dari) ?>" style="max-width:165px"><span style="align-self:center">s/d</span><input type="date" name="sampai" value="<?= e($sampai) ?>" style="max-width:165px">
  <button class="btn"><?= ikon('cari', 16) ?> Terapkan</button><a class="btn abu" href="?">Tahun ini</a>
</form>
<?php if ($ket !== ''): ?><p class="muted" style="margin:-4px 0 14px"><?= e($ket) ?></p><?php endif; ?>
<?php }
function kartu(string $label, string $nilai, string $url = ''): void {
    echo '<div>' . ($url !== '' ? '<a href="' . e($url) . '" style="text-decoration:none;color:inherit;display:block">' : '') . '<span>' . e($label) . '</span><b>' . $nilai . '</b>' . ($url !== '' ? '<small class="muted">lihat data &rarr;</small></a>' : '') . '</div>';
}
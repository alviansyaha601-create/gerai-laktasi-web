<?php
// Konstanta dan aturan alur pesanan yang dipakai bersama modul pesanan.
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
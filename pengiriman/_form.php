<?php
// Konstanta dan validasi pengiriman. Pengiriman dibuat dari Detail Pesanan (tombol Serahkan ke Kurir),
// statusnya diubah lewat dropdown di daftar pengiriman.
const STATUS_KIRIM = ['Dikemas', 'Dalam Perjalanan', 'Terkirim', 'Gagal'];
// Status pengiriman hanya boleh maju. Terkirim adalah akhir; Gagal boleh dikirim ulang (Dalam Perjalanan).
const ALUR_KIRIM = ['Dikemas' => ['Dalam Perjalanan', 'Terkirim', 'Gagal'], 'Dalam Perjalanan' => ['Terkirim', 'Gagal'], 'Gagal' => ['Dalam Perjalanan'], 'Terkirim' => []];
const EKSPEDISI = ['JNE', 'J&T Express', 'SiCepat', 'Anteraja', 'Ninja Xpress', 'ID Express', 'GoSend', 'GrabExpress'];
function validasi_pengiriman(array $in): array {
    $err = [];
    if ($in['nomor_resi'] === '') $err['nomor_resi'] = 'Nomor resi wajib diisi.';
    elseif (strlen($in['nomor_resi']) > 30) $err['nomor_resi'] = 'Nomor resi maksimal 30 karakter.';
    if ($in['nama_ekspedisi'] === '') $err['nama_ekspedisi'] = 'Ekspedisi wajib diisi.';
    elseif (strlen($in['nama_ekspedisi']) > 30) $err['nama_ekspedisi'] = 'Nama ekspedisi maksimal 30 karakter.';
    $d = DateTime::createFromFormat('Y-m-d', $in['tanggal_kirim']);
    if (!$d || $d->format('Y-m-d') !== $in['tanggal_kirim']) $err['tanggal_kirim'] = 'Tanggal kirim wajib diisi dengan benar.';
    return $err;
}
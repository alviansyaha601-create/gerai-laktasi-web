<?php
// Fungsi bantu BERSAMA untuk semua modul. Jangan diduplikasi di file lain.
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Jakarta');

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): void { header("Location: $url"); exit; }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function flash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function flash_show(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="alert ' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

// ID tabel berformat teks (PL001, SKU001, PS001, DP001, ...), BUKAN auto-increment.
// $table/$col/$prefix hanya boleh dari kode, bukan input user. Contoh: next_id($pdo,'pelanggan','pelanggan_id','PL')
function next_id(PDO $pdo, string $table, string $col, string $prefix, int $pad = 3): string {
    // Di dalam transaksi: kunci per tabel supaya dua staf yang menyimpan bersamaan tidak mendapat ID yang sama.
    if ($pdo->inTransaction()) $pdo->prepare('SELECT pg_advisory_xact_lock(hashtext(?))')->execute(['next_id_' . $table]);
    $from = strlen($prefix) + 1;
    $n = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING($col FROM $from) AS INTEGER)),0)+1 FROM $table")->fetchColumn();
    return $prefix . str_pad((string)$n, $pad, '0', STR_PAD_LEFT);
}

// Jalankan $fn($pdo) dalam satu transaksi. Jika ID baru bentrok dengan penyimpanan lain (PK duplikat),
// diulang otomatis dengan ID berikutnya. Exception lain dilempar kembali setelah rollback.
function dalam_transaksi(PDO $pdo, callable $fn, int $maks = 4) {
    for ($i = 1; ; $i++) {
        try {
            $pdo->beginTransaction();
            $hasil = $fn($pdo);
            $pdo->commit();
            return $hasil;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $pk = $e instanceof PDOException && $e->getCode() === '23505' && strpos($e->getMessage(), '_pkey') !== false;
            if ($pk && $i < $maks) continue;
            throw $e;
        }
    }
}

// Tagihan = total pesanan - voucher. Dibayar = nominal terkonfirmasi (hanya bila status Lunas), selain itu 0.
function tagihan(array $p): int { return (int)$p['total_pesanan'] - (int)$p['potongan_voucher']; }
function dibayar(array $p): int { return $p['status_pembayaran'] === 'Lunas' ? (int)$p['jumlah_pembayaran'] : 0; }

// Bantuan form: pesan error di bawah isian, daftar <option>, validasi tanggal (YYYY-MM-DD).
function err_t(array $err, string $k): void { if (isset($err[$k])) echo '<div class="err-text">' . e($err[$k]) . '</div>'; }
function opsi(array $daftar, string $dipilih): void { foreach ($daftar as $o) echo '<option ' . ($o === $dipilih ? 'selected' : '') . '>' . e($o) . '</option>'; }
function tanggal_ok(string $t, bool $boleh_depan = false): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return false;
    return $boleh_depan || $t <= date('Y-m-d');
}

// Pesan ramah untuk pelanggaran constraint PostgreSQL (SQLSTATE).
function db_error_message(PDOException $e): string {
    switch ($e->getCode()) {
        case '23503': return 'Data tidak bisa diubah/dihapus karena masih dipakai tabel lain (foreign key).';
        case '23505':
            $m = $e->getMessage();
            if (strpos($m, 'nomor_resi') !== false) return 'Nomor resi sudah dipakai pengiriman lain.';
            if (strpos($m, '_pkey') !== false) return 'ID data baru bentrok dengan penyimpanan lain yang berjalan bersamaan. Silakan simpan ulang.';
            return 'Data sudah ada (nilai harus unik).';
        case '23514': return 'Data melanggar aturan (CHECK constraint), periksa format isian.';
        case '23502': return 'Ada isian wajib yang masih kosong.';
        default:      return 'Terjadi kesalahan database.';
    }
}

// Label status berwarna. Pakai: echo badge($row['status_pesanan']);
function badge(string $s): string {
    $ok  = ['Lunas','Selesai','Terkirim','Diterima','Disetujui','Baik'];
    $bad = ['Gagal','Dibatalkan','Ditolak','Rusak','Cacat'];
    $cls = in_array($s, $ok, true) ? 'ok' : (in_array($s, $bad, true) ? 'bad' : 'warn');
    return '<span class="pill ' . $cls . '">' . e($s) . '</span>';
}

// Ikon SVG sederhana. Pakai: echo ikon('plus');
function ikon(string $nama, int $ukuran = 18): string {
    $p = [
      'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
      'pesanan'   => '<circle cx="9" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/>',
      'produk'    => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
      'pelanggan' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 12 0v1"/><path d="M16 4a4 4 0 0 1 0 8M22 21v-1a6 6 0 0 0-4-5.6"/>',
      'pengiriman'=> '<path d="M1 4h13v12H1z"/><path d="M14 8h4l4 4v4h-8z"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
      'retur'     => '<path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
      'klaim'     => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
      'pengadaan' => '<path d="M3 7h11v10H3z"/><path d="M14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/><path d="M6 3l2 2 4-4" transform="translate(0 1)"/>',
      'supplier'  => '<path d="M3 21V9l6-4v16"/><path d="M9 21V11l6-3v13"/><path d="M15 21V13l6-2v10z"/>',
      'forwarder' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
      'keluar'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
      'kalender'  => '<rect x="3" y="4" width="18" height="17" rx="3"/><path d="M8 2v4M16 2v4M3 10h18"/>',
      'laporan'   => '<path d="M4 20V4"/><path d="M4 20h16"/><rect x="7" y="11" width="3" height="6" rx=".6"/><rect x="12" y="7" width="3" height="10" rx=".6"/><rect x="17" y="13" width="3" height="4" rx=".6"/>',
      'uang'      => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/>',
      'refresh'   => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
      'plus'      => '<path d="M12 5v14M5 12h14"/>',
      'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
      'hapus'     => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/>',
      'cari'      => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
      'stok'      => '<path d="M4 7l8-4 8 4v10l-8 4-8-4z"/><path d="M12 11v10M12 11L4 7M12 11l8-4"/>',
      'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
    ];
    return '<svg class="ikon" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nama] ?? '') . '</svg>';
}

// Kartu judul halaman. $aksiHtml = tombol di kanan (boleh kosong).
function tanggal_id(?int $ts = null): string {
    $hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $ts = $ts ?? time();
    return $hari[(int)date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}
function judul_halaman(string $judul, string $aksiHtml = ''): void {
    echo '<div class="judul-halaman"><div><h1>' . e($judul) . '</h1><p class="tgl-hari">' . e(tanggal_id()) . '</p></div>'
       . '<div class="judul-kanan">' . $aksiHtml . '</div></div>';
}
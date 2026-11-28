<?php
// Aturan bisnis pengadaan. Semua fungsi mengembalikan [bool ok, string pesan] dan dijalankan dalam transaksi.
require_once __DIR__ . '/helpers.php';

const STATUS_PENGADAAN = ['Dipesan', 'Dalam Pengiriman', 'Diterima Sebagian', 'Diterima'];

function pengadaan_kunci(PDO $pdo, string $id) {
    $q = $pdo->prepare('SELECT * FROM pengadaan WHERE pengadaan_id = ? FOR UPDATE'); $q->execute([$id]);
    return $q->fetch();
}

// $baris = [['sku'=>, 'qty'=>, 'harga'=>], ...]  (sudah divalidasi bentuknya oleh pemanggil)
// $supBaru / $fwdBaru (opsional): data supplier/forwarder baru yang dibuat dalam transaksi yang sama (gagal satu, batal semua).
function pengadaan_buat(PDO $pdo, ?string $supplier, ?string $forwarder, string $tanggal, array $baris, ?array $supBaru = null, ?array $fwdBaru = null): array {
    try {
        $id = dalam_transaksi($pdo, function (PDO $pdo) use ($supplier, $forwarder, $tanggal, $baris, $supBaru, $fwdBaru) {
            if ($supBaru) {
                $supplier = next_id($pdo, 'supplier', 'supplier_id', 'SUP');
                $pdo->prepare('INSERT INTO supplier VALUES (?,?,?)')->execute([$supplier, $supBaru['supplier_nama'], $supBaru['supplier_kontak']]);
                if ($supBaru['jenis'] === 'Dalam Negeri') $pdo->prepare('INSERT INTO dalam_negeri VALUES (?,?,?)')->execute([$supplier, $supBaru['kota'], $supBaru['npwp']]);
                else $pdo->prepare('INSERT INTO luar_negeri VALUES (?,?,?)')->execute([$supplier, $supBaru['negara'], $supBaru['mata_uang']]);
            }
            if ($fwdBaru) {
                $forwarder = next_id($pdo, 'forwarder', 'forwarder_id', 'FWD');
                $pdo->prepare('INSERT INTO forwarder VALUES (?,?,?)')->execute([$forwarder, $fwdBaru['forwarder_nama'], $fwdBaru['forwarder_kontak']]);
            }
            $total = 0;
            foreach ($baris as $b) $total += $b['qty'] * $b['harga'];
            $id = next_id($pdo, 'pengadaan', 'pengadaan_id', 'PGD');
            $pdo->prepare("INSERT INTO pengadaan VALUES (?,?,?,?,?,'Dipesan')")->execute([$id, $supplier, $forwarder, $tanggal, $total]);
            foreach ($baris as $b) {
                $did = next_id($pdo, 'detail_pengadaan', 'detail_pengadaan_id', 'DPG');
                $pdo->prepare('INSERT INTO detail_pengadaan VALUES (?,?,?,?,?,?)')->execute([$did, $id, $b['sku'], $b['qty'], $b['harga'], $b['qty'] * $b['harga']]);
            }
            return $id;
        });
        return [true, $id];
    } catch (PDOException $e) {
        return [false, ($e->getCode() === '23505' && strpos($e->getMessage(), 'npwp') !== false) ? 'NPWP supplier baru sudah dipakai supplier lain.' : db_error_message($e)];
    }
}

// Dipesan -> Dalam Pengiriman (barang sudah dikirim supplier/forwarder, belum diterima).
function pengadaan_kirim(PDO $pdo, string $id): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id) {
            $p = pengadaan_kunci($pdo, $id);
            if (!$p) return [false, 'Pengadaan tidak ditemukan.'];
            if ($p['status_penerimaan'] !== 'Dipesan') return [false, "Status pengadaan $id sudah {$p['status_penerimaan']}."];
            $pdo->prepare("UPDATE pengadaan SET status_penerimaan = 'Dalam Pengiriman' WHERE pengadaan_id = ?")->execute([$id]);
            return [true, "Pengadaan $id ditandai Dalam Pengiriman."];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}

// Terima barang SATU KALI. $in[detail_id] = ['layak'=>int,'rusak'=>int,'alasan'=>string].
// Layak -> menambah stok + harga_beli_terakhir produk. Rusak -> otomatis dibuat Klaim Supplier (status Diajukan).
function pengadaan_terima(PDO $pdo, string $id, array $in): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id, $in) {
            $p = pengadaan_kunci($pdo, $id);
            if (!$p) return [false, 'Pengadaan tidak ditemukan.'];
            if (!in_array($p['status_penerimaan'], ['Dipesan', 'Dalam Pengiriman'], true))
                return [false, "Pengadaan $id sudah diterima ({$p['status_penerimaan']}); penerimaan hanya bisa dicatat satu kali."];
            $q = $pdo->prepare('SELECT * FROM detail_pengadaan WHERE pengadaan_id = ? ORDER BY detail_pengadaan_id'); $q->execute([$id]);
            $detail = $q->fetchAll();
            $lengkap = true; $totalMasuk = 0; $nKlaim = 0; $nStok = 0;
            foreach ($detail as $d) {
                $x = $in[$d['detail_pengadaan_id']] ?? ['layak' => 0, 'rusak' => 0, 'alasan' => ''];
                $layak = (int)$x['layak']; $rusak = (int)$x['rusak']; $jml = (int)$d['jumlah_barang'];
                if ($layak < 0 || $rusak < 0) return [false, "Jumlah {$d['sku']} tidak boleh negatif."];
                if ($layak + $rusak > $jml) return [false, "Barang {$d['sku']} diterima " . ($layak + $rusak) . " melebihi yang dipesan ($jml)."];
                if ($rusak > 0) {
                    $alasan = trim($x['alasan']);
                    if ($alasan === '') return [false, "Isi alasan kerusakan untuk {$d['sku']}."];
                    if (mb_strlen($alasan) > 100) return [false, "Alasan kerusakan {$d['sku']} maksimal 100 karakter."];
                }
                if ($layak + $rusak < $jml) $lengkap = false;
                $totalMasuk += $layak + $rusak;
            }
            if ($totalMasuk === 0) return [false, 'Isi jumlah barang yang diterima (layak atau rusak) minimal satu item.'];
            foreach ($detail as $d) {
                $x = $in[$d['detail_pengadaan_id']] ?? ['layak' => 0, 'rusak' => 0, 'alasan' => ''];
                $layak = (int)$x['layak']; $rusak = (int)$x['rusak'];
                if ($layak > 0) {
                    $pdo->prepare('UPDATE produk SET jumlah_stok = jumlah_stok + ?, harga_beli_terakhir = ?, tanggal_pembaruan = CURRENT_DATE WHERE sku = ?')
                        ->execute([$layak, $d['harga_beli'], $d['sku']]);
                    $nStok += $layak;
                }
                if ($rusak > 0) {
                    $kid = next_id($pdo, 'klaim', 'klaim_id', 'KL');
                    $pdo->prepare("INSERT INTO klaim VALUES (?,?,CURRENT_DATE,?,?,'Diajukan')")->execute([$kid, $d['detail_pengadaan_id'], $rusak, trim($x['alasan'])]);
                    $nKlaim++;
                }
            }
            $status = $lengkap ? 'Diterima' : 'Diterima Sebagian';
            $pdo->prepare('UPDATE pengadaan SET status_penerimaan = ? WHERE pengadaan_id = ?')->execute([$status, $id]);
            return [true, "Penerimaan $id dicatat ($status): stok bertambah $nStok unit" . ($nKlaim ? ", $nKlaim klaim supplier dibuat." : '.')];
        });
    } catch (PDOException $e) {
        return [false, ($e->getCode() === '23505' && strpos($e->getMessage(), 'klaim') !== false && strpos($e->getMessage(), '_pkey') === false)
            ? 'Klaim untuk item pengadaan ini sudah ada.' : db_error_message($e)];
    }
}

// Hapus hanya jika barang belum diterima (belum ada efek ke stok/klaim).
function pengadaan_hapus(PDO $pdo, string $id): array {
    try {
        return dalam_transaksi($pdo, function (PDO $pdo) use ($id) {
            $p = pengadaan_kunci($pdo, $id);
            if (!$p) return [false, 'Pengadaan tidak ditemukan.'];
            if (!in_array($p['status_penerimaan'], ['Dipesan', 'Dalam Pengiriman'], true))
                return [false, "Pengadaan $id sudah diterima, stok sudah bertambah, sehingga tidak bisa dihapus."];
            $pdo->prepare('DELETE FROM pengadaan WHERE pengadaan_id = ?')->execute([$id]);
            return [true, "Pengadaan $id dihapus."];
        });
    } catch (PDOException $e) { return [false, db_error_message($e)]; }
}
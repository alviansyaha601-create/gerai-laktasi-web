# Gerai Laktasi: Aplikasi Web Pemesanan Produk

Tugas Fase 4 Basis Data, Kelompok 6, Paralel 2, IPB.
Aplikasi CRUD PHP + PostgreSQL untuk proses bisnis **Pemesanan Produk**.

Modul: Dashboard, Pesanan (multi-item), Pengiriman, Retur Pelanggan, Produk & Riwayat Stok, Pengadaan (+ Terima Barang), Klaim Supplier, Supplier, Forwarder, Pelanggan (+ riwayat pesanan), Laporan (Penjualan, Pembayaran, Persediaan, Pengadaan dengan filter periode).

## Alur bisnis
- **Pesanan**: Diproses → Dikemas → Dikirim → Selesai (atau Dibatalkan). Pembayaran dikonfirmasi dari Detail Pesanan dengan nominal sama dengan tagihan (total − voucher).
- **Pengiriman** dibuat dari Detail Pesanan lewat "Serahkan ke Kurir" (satu pengiriman hanya untuk satu pelanggan). Pesanan baru bisa Selesai jika paket berstatus Terkirim.
- **Stok** berkurang saat pesanan dibuat dan kembali hanya jika pesanan dibatalkan/dihapus sebelum dikirim.
- **Retur Pelanggan**: diajukan dari Detail Pesanan (pesanan sudah dikirim). Saat diperiksa: Setuju + kondisi Baik → stok bertambah; Tukar Barang → stok pengganti berkurang; Tolak → stok tetap. Retur hanya bisa diperiksa sekali.
- **Pengadaan**: Dipesan → Dalam Pengiriman → Terima Barang (satu kali). Barang layak masuk stok dan memperbarui harga beli terakhir; barang rusak otomatis menjadi Klaim Supplier. Total yang diterima kurang dari pesanan → "Diterima Sebagian".
- **Klaim Supplier**: Diajukan → Diproses → Disetujui → Selesai (atau Ditolak). Stok barang pengganti bertambah satu kali saat Selesai.
- **Riwayat Stok** dihitung dari dokumen (pesanan, pengadaan diterima, retur, klaim selesai) karena skema tidak punya tabel riwayat stok.
- Supplier atau forwarder baru bisa dibuat langsung dari form Pengadaan Baru (satu transaksi dengan pengadaannya).
- Supplier berjenis Dalam Negeri (kota, NPWP 16 digit) atau Luar Negeri (negara, mata uang 3 huruf).

## Kebutuhan
- XAMPP (Apache + PHP 8) dengan ekstensi `pdo_pgsql` aktif
- PostgreSQL 16 dan DBeaver

## Cara menjalankan
1. Buka DBeaver, buat database baru bernama `gerai_laktasi`.
2. Jalankan file SQL di folder `database/` berurutan: tabel dulu, lalu data awal.
3. Salin folder proyek ke `C:\xampp\htdocs\GeraiLaktasi\`.
4. Salin `config/config.example.php` menjadi `config/config.php`, lalu isi password PostgreSQL milik sendiri.
5. Nyalakan Apache di XAMPP, lalu buka `http://localhost/GeraiLaktasi/`.
6. Masuk dengan akun admin bawaan: username `admin`, password `admin123` (bisa diganti lewat `admin_user` dan `admin_pass` di `config/config.php`).

## Aturan kerja kelompok
- Skema database tidak boleh diubah (ikut Fase 3).
- Fungsi bersama ada di `includes/helpers.php`. Jangan diduplikasi.
- Modul baru meniru pola folder `pelanggan/`.
- `config/config.php` berisi password pribadi dan tidak di-commit.
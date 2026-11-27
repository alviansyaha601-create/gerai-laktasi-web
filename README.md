# Gerai Laktasi: Aplikasi Web Pemesanan Produk

Tugas Fase 4 Basis Data, Kelompok 6, Paralel 2, IPB.
Aplikasi CRUD PHP + PostgreSQL untuk proses bisnis **Pemesanan Produk**.

Modul: Dashboard, Pesanan (multi-item), Produk, Pelanggan, Pengiriman.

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
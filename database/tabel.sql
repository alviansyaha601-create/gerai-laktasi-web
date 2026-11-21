CREATE TABLE pelanggan (
  pelanggan_id       VARCHAR(5)   PRIMARY KEY CHECK (pelanggan_id ~ '^PL[0-9]{3}$'),
  pelanggan_nama     VARCHAR(100) NOT NULL,
  pelanggan_nomor_hp VARCHAR(13)  NOT NULL CHECK (pelanggan_nomor_hp ~ '^0[0-9]{9,12}$'),
  pelanggan_alamat   VARCHAR(200) NOT NULL
);

CREATE TABLE saluran (
  saluran_id   VARCHAR(5)  PRIMARY KEY CHECK (saluran_id ~ '^SL[0-9]{3}$'),
  saluran_nama VARCHAR(30) NOT NULL UNIQUE
               CHECK (saluran_nama IN ('Shopee','TikTok Shop','Tokopedia'))
);
CREATE TABLE pengiriman (
  pengiriman_id      VARCHAR(5)  PRIMARY KEY CHECK (pengiriman_id ~ '^PG[0-9]{3}$'),
  nomor_resi         VARCHAR(30) NOT NULL UNIQUE,
  nama_ekspedisi     VARCHAR(30) NOT NULL,
  tanggal_kirim      DATE        NOT NULL,
  status_pengiriman  VARCHAR(20) NOT NULL
    CHECK (status_pengiriman IN ('Dikemas','Dalam Perjalanan','Terkirim','Gagal'))
);

CREATE TABLE pesanan (
  pesanan_id         VARCHAR(5) PRIMARY KEY CHECK (pesanan_id ~ '^PS[0-9]{3}$'),
  waktu_pesanan      TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_pesanan     VARCHAR(20) NOT NULL DEFAULT 'Diproses'
    CHECK (status_pesanan IN ('Diproses','Dikemas','Dikirim','Selesai','Dibatalkan')),
  total_pesanan      NUMERIC(12,0) NOT NULL CHECK (total_pesanan >= 0),
  potongan_voucher   NUMERIC(12,0) NOT NULL DEFAULT 0 CHECK (potongan_voucher >= 0),
  pelanggan_id       VARCHAR(5) NOT NULL REFERENCES pelanggan(pelanggan_id),
  saluran_id         VARCHAR(5) NOT NULL REFERENCES saluran(saluran_id),
  pengiriman_id      VARCHAR(5) REFERENCES pengiriman(pengiriman_id) ON DELETE SET NULL,
  tanggal_pembayaran DATE,
  metode_pembayaran  VARCHAR(30),
  jumlah_pembayaran  NUMERIC(12,0) CHECK (jumlah_pembayaran >= 0),
  status_pembayaran  VARCHAR(25) NOT NULL DEFAULT 'Belum Terkonfirmasi'
    CHECK (status_pembayaran IN ('Lunas','Belum Terkonfirmasi','Gagal')),
  CHECK (potongan_voucher <= total_pesanan),
  CHECK (jumlah_pembayaran IS NULL OR jumlah_pembayaran = total_pesanan - potongan_voucher),
  CHECK (status_pembayaran <> 'Lunas' OR (tanggal_pembayaran IS NOT NULL
         AND metode_pembayaran IS NOT NULL AND jumlah_pembayaran IS NOT NULL))
);

CREATE TABLE produk (
  sku                 VARCHAR(6)   PRIMARY KEY CHECK (sku ~ '^SKU[0-9]{3}$'),
  produk_nama         VARCHAR(100) NOT NULL,
  produk_deskripsi    TEXT,
  harga_beli_terakhir NUMERIC(12,0) NOT NULL CHECK (harga_beli_terakhir >= 0),
  harga_jual          NUMERIC(12,0) NOT NULL CHECK (harga_jual >= 0),
  foto                VARCHAR(255),
  jumlah_stok         INTEGER NOT NULL DEFAULT 0 CHECK (jumlah_stok >= 0),
  tanggal_pembaruan   DATE NOT NULL DEFAULT CURRENT_DATE
);
CREATE TABLE detail_pesanan (
  detail_pesanan_id VARCHAR(5) PRIMARY KEY CHECK (detail_pesanan_id ~ '^DP[0-9]{3}$'),
  pesanan_id    VARCHAR(5) NOT NULL REFERENCES pesanan(pesanan_id) ON DELETE CASCADE,
  sku           VARCHAR(6) NOT NULL REFERENCES produk(sku),
  jumlah_barang INTEGER NOT NULL CHECK (jumlah_barang > 0),
  harga_satuan  NUMERIC(12,0) NOT NULL CHECK (harga_satuan >= 0),
  subtotal      NUMERIC(12,0) NOT NULL CHECK (subtotal >= 0),
  bonus_barang  VARCHAR(20) NOT NULL DEFAULT 'Tidak'
    CHECK (bonus_barang = 'Tidak' OR bonus_barang ~ '^Bonus [0-9]+$'),
  CHECK (subtotal = jumlah_barang * harga_satuan)
);
CREATE TABLE retur (
  retur_id           VARCHAR(5) PRIMARY KEY CHECK (retur_id ~ '^RT[0-9]{3}$'),
  detail_pesanan_id  VARCHAR(5) NOT NULL UNIQUE REFERENCES detail_pesanan(detail_pesanan_id),
  tanggal_retur      DATE NOT NULL,
  jumlah_retur       INTEGER NOT NULL CHECK (jumlah_retur > 0),
  alasan_retur       VARCHAR(100) NOT NULL,
  status_retur       VARCHAR(20) NOT NULL
    CHECK (status_retur IN ('Diajukan','Disetujui','Ditolak','Selesai')),
  kondisi_barang     VARCHAR(20) NOT NULL CHECK (kondisi_barang IN ('Baik','Rusak','Cacat')),
  jenis_penyelesaian VARCHAR(20) NOT NULL
    CHECK (jenis_penyelesaian IN ('Refund','Tukar Barang','Voucher'))
);

CREATE TABLE supplier (
  supplier_id     VARCHAR(6)   PRIMARY KEY CHECK (supplier_id ~ '^SUP[0-9]{3}$'),
  supplier_nama   VARCHAR(100) NOT NULL,
  supplier_kontak VARCHAR(13)  NOT NULL CHECK (supplier_kontak ~ '^0[0-9]{9,12}$')
);
CREATE TABLE dalam_negeri (
  supplier_id VARCHAR(6) PRIMARY KEY REFERENCES supplier(supplier_id) ON DELETE CASCADE,
  kota        VARCHAR(50) NOT NULL,
  npwp        CHAR(16)    NOT NULL UNIQUE CHECK (npwp ~ '^[0-9]{16}$')
);
CREATE TABLE luar_negeri (
  supplier_id VARCHAR(6) PRIMARY KEY REFERENCES supplier(supplier_id) ON DELETE CASCADE,
  negara      VARCHAR(50) NOT NULL,
  mata_uang   CHAR(3)     NOT NULL CHECK (mata_uang ~ '^[A-Z]{3}$')
);
CREATE TABLE forwarder (
  forwarder_id      VARCHAR(6)   PRIMARY KEY CHECK (forwarder_id ~ '^FWD[0-9]{3}$'),
  forwarder_nama    VARCHAR(100) NOT NULL,
  forwarder_kontak  VARCHAR(13)  NOT NULL CHECK (forwarder_kontak ~ '^0[0-9]{9,12}$')
);
CREATE TABLE pengadaan (
  pengadaan_id      VARCHAR(6) PRIMARY KEY CHECK (pengadaan_id ~ '^PGD[0-9]{3}$'),
  supplier_id       VARCHAR(6) NOT NULL REFERENCES supplier(supplier_id),
  forwarder_id      VARCHAR(6) REFERENCES forwarder(forwarder_id),
  tanggal_pengadaan DATE NOT NULL,
  total_pengadaan   NUMERIC(14,0) NOT NULL CHECK (total_pengadaan >= 0),
  status_penerimaan VARCHAR(20) NOT NULL
    CHECK (status_penerimaan IN ('Dipesan','Dalam Pengiriman','Diterima Sebagian','Diterima'))
);
CREATE TABLE detail_pengadaan (
  detail_pengadaan_id VARCHAR(6) PRIMARY KEY CHECK (detail_pengadaan_id ~ '^DPG[0-9]{3}$'),
  pengadaan_id  VARCHAR(6) NOT NULL REFERENCES pengadaan(pengadaan_id) ON DELETE CASCADE,
  sku           VARCHAR(6) NOT NULL REFERENCES produk(sku),
  jumlah_barang INTEGER NOT NULL CHECK (jumlah_barang > 0),
  harga_beli    NUMERIC(12,0) NOT NULL CHECK (harga_beli >= 0),
  subtotal      NUMERIC(14,0) NOT NULL CHECK (subtotal >= 0),
  CHECK (subtotal = jumlah_barang * harga_beli)
);
CREATE TABLE klaim (
  klaim_id            VARCHAR(5) PRIMARY KEY CHECK (klaim_id ~ '^KL[0-9]{3}$'),
  detail_pengadaan_id VARCHAR(6) NOT NULL UNIQUE REFERENCES detail_pengadaan(detail_pengadaan_id),
  tanggal_klaim       DATE NOT NULL,
  jumlah_rusak        INTEGER NOT NULL CHECK (jumlah_rusak > 0),
  alasan_klaim        VARCHAR(100) NOT NULL,
  status_klaim        VARCHAR(20) NOT NULL
    CHECK (status_klaim IN ('Diajukan','Diproses','Disetujui','Ditolak','Selesai'))
);
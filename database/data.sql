INSERT INTO pelanggan VALUES
('PL001','Siti Rahmawati','081234567801','Jl. Pajajaran No. 12, Bogor'),
('PL002','Dewi Lestari','081234567802','Jl. Margonda Raya No. 45, Depok'),
('PL003','Rina Oktaviani','081234567803','Jl. Fatmawati No. 8, Jakarta Selatan'),
('PL004','Ayu Anggraini','081234567804','Jl. Ahmad Yani No. 21, Bekasi'),
('PL005','Maya Sari','081234567805','Jl. Dago No. 77, Bandung'),
('PL006','Nurul Hidayah','081234567806','Jl. BSD Raya No. 5, Tangerang');

INSERT INTO saluran VALUES
('SL001','Shopee'),('SL002','TikTok Shop'),('SL003','Tokopedia');

INSERT INTO produk VALUES
('SKU001','Pigeon Botol PP 240 ml','Botol susu bayi wide neck',45000,65000,'sku001.jpg',92,'2026-11-01'),
('SKU002','Pampers Premium Care Pants M52','Popok celana ukuran M isi 52',185000,219000,'sku002.jpg',35,'2026-11-01'),
('SKU003','Medela Swing Maxi Pompa ASI','Pompa ASI elektrik double',2650000,3150000,'sku003.jpg',4,'2026-11-01'),
('SKU004','Lansinoh HPA Lanolin 40 g','Krim puting ibu menyusui',175000,215000,'sku004.jpg',28,'2026-11-01'),
('SKU005','Baby Wipes Sensitif 50s','Tisu basah bayi tanpa alkohol',18000,28000,'sku005.jpg',109,'2026-11-01'),
('SKU006','Spectra S1 Plus Pompa ASI','Pompa ASI elektrik portabel',1650000,1950000,'sku006.jpg',4,'2026-11-01'),
('SKU007','Cooler Bag ASI + 4 Ice Gel','Tas penyimpan ASIP',150000,199000,'sku007.jpg',27,'2026-11-01'),
('SKU008','Nursing Pad Washable (4 pcs)','Breast pad kain dapat dicuci',40000,65000,'sku008.jpg',45,'2026-11-01');

INSERT INTO pengiriman VALUES
('PG001','JNE0012345678','JNE','2026-10-02','Terkirim'),
('PG002','SCP002345678901','SiCepat','2026-10-06','Terkirim'),
('PG003','JP3456789012','J&T Express','2026-10-10','Terkirim'),
('PG004','JNE0045678901','JNE','2026-10-15','Dalam Perjalanan'),
('PG005','ANT5567890123','Anteraja','2026-10-21','Dikemas'),
('PG006','TKP0067890123','J&T Express','2026-10-26','Terkirim');

INSERT INTO pesanan VALUES
('PS001','2026-10-02 09:15','Selesai',214000,10000,'PL001','SL001','PG001','2026-10-02','ShopeePay',204000,'Lunas'),
('PS002','2026-10-05 14:30','Selesai',438000,20000,'PL002','SL002','PG002','2026-10-05','TikTok Pay',418000,'Lunas'),
('PS003','2026-10-09 11:05','Selesai',2149000,50000,'PL003','SL003','PG003','2026-10-09','Transfer BCA',2099000,'Lunas'),
('PS004','2026-10-14 16:45','Dikirim',495000,0,'PL004','SL002','PG004','2026-10-14','TikTok Pay',495000,'Lunas'),
('PS005','2026-10-20 10:20','Dikemas',3150000,100000,'PL005','SL001','PG005','2026-10-20','ShopeePay',3050000,'Lunas'),
('PS006','2026-10-25 13:00','Selesai',251000,0,'PL006','SL003','PG006','2026-10-25','Transfer BCA',251000,'Lunas'),
('PS007','2026-11-01 19:10','Diproses',219000,0,'PL001','SL002',NULL,'2026-11-01','QRIS',219000,'Belum Terkonfirmasi'),
('PS008','2026-10-02 10:00','Selesai',28000,0,'PL001','SL001','PG001','2026-10-02','ShopeePay',28000,'Lunas');

INSERT INTO detail_pesanan VALUES
('DP001','PS001','SKU001',2,65000,130000,'Tidak'),
('DP002','PS001','SKU005',3,28000,84000,'Bonus 1'),
('DP003','PS002','SKU002',2,219000,438000,'Tidak'),
('DP004','PS003','SKU006',1,1950000,1950000,'Tidak'),
('DP005','PS003','SKU007',1,199000,199000,'Tidak'),
('DP006','PS004','SKU004',2,215000,430000,'Tidak'),
('DP007','PS004','SKU008',1,65000,65000,'Tidak'),
('DP008','PS005','SKU003',1,3150000,3150000,'Tidak'),
('DP009','PS006','SKU001',3,65000,195000,'Tidak'),
('DP010','PS006','SKU005',2,28000,56000,'Tidak'),
('DP011','PS007','SKU002',1,219000,219000,'Tidak'),
('DP012','PS008','SKU005',1,28000,28000,'Tidak');

INSERT INTO retur VALUES
('RT001','DP001','2026-10-08',1,'Botol retak saat diterima','Selesai','Rusak','Tukar Barang'),
('RT002','DP003','2026-10-12',1,'Ukuran tidak sesuai','Disetujui','Baik','Refund'),
('RT003','DP005','2026-10-15',1,'Resleting tidak berfungsi','Diajukan','Cacat','Tukar Barang'),
('RT004','DP009','2026-10-28',1,'Salah pilih produk','Ditolak','Baik','Refund'),
('RT005','DP012','2026-10-10',1,'Kemasan sobek','Selesai','Rusak','Voucher');

INSERT INTO supplier VALUES
('SUP001','PT Mitra Bayi Sejahtera','0215550101'),
('SUP002','CV Sehat Ibu Anak','0225550102'),
('SUP003','PT Distribusi Medika Utama','0315550103'),
('SUP004','PT Kencana Perlengkapan Bayi','0215550104'),
('SUP005','CV Berkah Baby Mart','0245550105'),
('SUP006','Medela Asia Pacific Pte Ltd','0655550106'),
('SUP007','Lansinoh Laboratories Inc','0125550107'),
('SUP008','Spectra Baby Korea Co Ltd','0825550108'),
('SUP009','Sakura Baby Supplies Co Ltd','0815550109'),
('SUP010','Maple Infant Products Ltd','0615550110');
INSERT INTO dalam_negeri VALUES
('SUP001','Jakarta','0123456789012001'),('SUP002','Bandung','0123456789012002'),
('SUP003','Surabaya','0123456789012003'),('SUP004','Tangerang','0123456789012004'),
('SUP005','Semarang','0123456789012005');
INSERT INTO luar_negeri VALUES
('SUP006','Singapura','SGD'),('SUP007','Amerika Serikat','USD'),('SUP008','Korea Selatan','KRW'),('SUP009','Jepang','JPY'),('SUP010','Australia','AUD');

INSERT INTO forwarder VALUES
('FWD001','PT Cipta Kargo Nusantara','0215560201'),
('FWD002','PT Sinar Global Logistik','0215560202'),
('FWD003','PT Samudra Express Cargo','0215560203'),
('FWD004','PT Dwi Jaya Freight','0215560204'),
('FWD005','PT Mega Lintas Kargo','0215560205');

INSERT INTO pengadaan VALUES
('PGD001','SUP001',NULL,'2026-09-01',6660000,'Diterima'),
('PGD002','SUP002',NULL,'2026-09-05',7400000,'Diterima'),
('PGD003','SUP006','FWD001','2026-09-10',13250000,'Diterima'),
('PGD004','SUP007','FWD002','2026-09-20',5250000,'Diterima'),
('PGD005','SUP008','FWD003','2026-09-25',8250000,'Diterima'),
('PGD006','SUP003',NULL,'2026-10-12',6500000,'Diterima Sebagian'),
('PGD007','SUP006','FWD004','2026-10-28',7950000,'Dalam Pengiriman');

INSERT INTO detail_pengadaan VALUES
('DPG001','PGD001','SKU001',100,45000,4500000),
('DPG002','PGD001','SKU005',120,18000,2160000),
('DPG003','PGD002','SKU002',40,185000,7400000),
('DPG004','PGD003','SKU003',5,2650000,13250000),
('DPG005','PGD004','SKU004',30,175000,5250000),
('DPG006','PGD005','SKU006',5,1650000,8250000),
('DPG007','PGD006','SKU007',30,150000,4500000),
('DPG008','PGD006','SKU008',50,40000,2000000),
('DPG009','PGD007','SKU003',3,2650000,7950000);

INSERT INTO klaim VALUES
('KL001','DPG001','2026-09-04',3,'Botol pecah saat pengiriman','Selesai'),
('KL002','DPG002','2026-09-04',5,'Kemasan sobek','Disetujui'),
('KL003','DPG003','2026-09-08',2,'Kemasan penyok/rusak','Diproses'),
('KL004','DPG007','2026-10-16',2,'Resleting cacat produksi','Diajukan'),
('KL005','DPG008','2026-10-16',4,'Jahitan lepas','Ditolak');
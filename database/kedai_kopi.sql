-- ============================================================
-- Manajemen Produk dan Persediaan Kedai Kopi
-- Basis data: kedai_kopi (MySQL / MariaDB)
-- Sesuai Bab 4 buku "Manajemen Produk dan Persediaan Kedai Kopi"
-- 8 tabel Bab 4 + 3 tabel menu jual (menu, penjualan,
-- detail_penjualan). JANGAN ubah nama tabel / kolom: database ini dipakai
-- bersama dengan tim (dua tampilan web berbeda, satu database).
-- Cara import: phpMyAdmin > pilih database kedai_kopi (atau buat
-- baru) > Import > pilih file ini. Atau di terminal:
--   mysql -u root -p < kedai_kopi.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS kedai_kopi
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE kedai_kopi;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_penjualan;
DROP TABLE IF EXISTS penjualan;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS detail_stok_keluar;
DROP TABLE IF EXISTS detail_stok_masuk;
DROP TABLE IF EXISTS stok_keluar;
DROP TABLE IF EXISTS stok_masuk;
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS pemasok;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS pengguna;
SET FOREIGN_KEY_CHECKS = 1;

-- Tabel 4.2 Pengguna
CREATE TABLE pengguna (
  id_pengguna   INT AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(50) NOT NULL,
  email         VARCHAR(50) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,
  role          ENUM('admin','staf gudang','kasir') NOT NULL DEFAULT 'staf gudang',
  status        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  tanggal_daftar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4.3 Kategori
CREATE TABLE kategori (
  id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4.4 Pemasok
CREATE TABLE pemasok (
  id_pemasok   INT AUTO_INCREMENT PRIMARY KEY,
  nama_pemasok VARCHAR(50) NOT NULL,
  no_telepon   VARCHAR(20) NOT NULL DEFAULT '',
  alamat       TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4.5 Produk
CREATE TABLE produk (
  id_produk    INT AUTO_INCREMENT PRIMARY KEY,
  id_kategori  INT NOT NULL,
  nama_produk  VARCHAR(50) NOT NULL,
  satuan       VARCHAR(15) NOT NULL,
  harga_beli   DECIMAL(10,2) NOT NULL DEFAULT 0,
  harga_jual   DECIMAL(10,2) NOT NULL DEFAULT 0,
  stok         INT NOT NULL DEFAULT 0,
  stok_minimum INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_produk_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori (id_kategori)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4.6 Stok Masuk
CREATE TABLE stok_masuk (
  id_masuk    INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  id_pemasok  INT NOT NULL,
  tanggal_masuk DATE NOT NULL,
  keterangan  VARCHAR(100) NOT NULL DEFAULT '',
  CONSTRAINT fk_masuk_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_masuk_pemasok FOREIGN KEY (id_pemasok)
    REFERENCES pemasok (id_pemasok)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4.7 Detail Stok Masuk
CREATE TABLE detail_stok_masuk (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_masuk  INT NOT NULL,
  id_produk INT NOT NULL,
  jumlah    INT NOT NULL,
  harga_beli DECIMAL(10,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_detail_masuk_masuk FOREIGN KEY (id_masuk)
    REFERENCES stok_masuk (id_masuk)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_masuk_produk FOREIGN KEY (id_produk)
    REFERENCES produk (id_produk)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4.8 Stok Keluar
CREATE TABLE stok_keluar (
  id_keluar    INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna  INT NOT NULL,
  tanggal_keluar DATE NOT NULL,
  alasan       ENUM('pemakaian','terjual','rusak') NOT NULL DEFAULT 'pemakaian',
  keterangan   VARCHAR(100) NOT NULL DEFAULT '',
  CONSTRAINT fk_keluar_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4.9 Detail Stok Keluar
CREATE TABLE detail_stok_keluar (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_keluar INT NOT NULL,
  id_produk INT NOT NULL,
  jumlah    INT NOT NULL,
  CONSTRAINT fk_detail_keluar_keluar FOREIGN KEY (id_keluar)
    REFERENCES stok_keluar (id_keluar)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_keluar_produk FOREIGN KEY (id_produk)
    REFERENCES produk (id_produk)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Menu Jual
-- Menu yang dijual ke pelanggan (mis. Es Kopi Susu). BERBEDA dari tabel
-- produk: produk adalah BAHAN BAKU gudang (biji kopi, susu, gula),
-- menu adalah hidangan jadi yang dibayar pelanggan di kasir.
-- Model "menu saja": penjualan menu TIDAK mengurangi stok bahan baku
-- (stok bahan tetap diatur lewat stok masuk/keluar gudang).
CREATE TABLE menu (
  id_menu   INT AUTO_INCREMENT PRIMARY KEY,
  nama_menu VARCHAR(50) NOT NULL UNIQUE,
  kategori  VARCHAR(50) NOT NULL DEFAULT 'Kopi',
  harga     DECIMAL(10,2) NOT NULL DEFAULT 0,
  satuan    VARCHAR(15) NOT NULL DEFAULT 'gelas',
  status    ENUM('tersedia','habis') NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Penjualan (transaksi kasir)
CREATE TABLE penjualan (
  id_penjualan INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna  INT NOT NULL,
  tanggal      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  metode_bayar ENUM('tunai','qris') NOT NULL DEFAULT 'tunai',
  total        DECIMAL(10,2) NOT NULL DEFAULT 0,
  tunai        DECIMAL(10,2) NOT NULL DEFAULT 0,
  kembalian    DECIMAL(10,2) NOT NULL DEFAULT 0,
  status       ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
  CONSTRAINT fk_jual_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Detail Penjualan (harga disimpan per baris: harga saat terjual)
CREATE TABLE detail_penjualan (
  id_detail    INT AUTO_INCREMENT PRIMARY KEY,
  id_penjualan INT NOT NULL,
  id_menu      INT NOT NULL,
  jumlah       INT NOT NULL,
  harga        DECIMAL(10,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_detail_jual FOREIGN KEY (id_penjualan)
    REFERENCES penjualan (id_penjualan)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_menu FOREIGN KEY (id_menu)
    REFERENCES menu (id_menu)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Data awal (seed)
-- Akun demo (password di-hash dengan password_hash() PHP):
--   admin@kedai.local / admin123  (role admin)
--   staf@kedai.local  / staf123   (role staf gudang)
-- ============================================================
INSERT INTO pengguna (nama, email, password, role, status) VALUES
  ('Administrator', 'admin@kedai.local', '$2y$12$eKvb/MDHb/asZAJ/yHmn9e7V8wfAyUhxGiAzlYGjw4Eoh3bSoxVCy', 'admin', 'aktif'),
  ('Staf Gudang', 'staf@kedai.local', '$2y$12$GBEZJiZ9m/5bOnuCV4gec.6KR3viQOlW/zKZ7931ZvB00KqspE69a', 'staf gudang', 'aktif'),
  ('Kasir', 'kasir@kedai.local', '$2y$12$fL1SltG0B73EUJsEfbhdyO4VSCh3HF6q2yHz5XBFNHyO/S1zeYQSu', 'kasir', 'aktif');

INSERT INTO kategori (nama_kategori) VALUES
  ('Kopi'),
  ('Susu'),
  ('Gula'),
  ('Makanan Ringan'),
  ('Perlengkapan');

INSERT INTO pemasok (nama_pemasok, no_telepon, alamat) VALUES
  ('PT Kopi Nusantara', '0215550101', 'Jl. Raya Bogor KM 12, Bogor'),
  ('CV Susu Segar Jaya', '081234567890', 'Jl. Merdeka No. 45, Jakarta'),
  ('Toko Bahan Baku Makmur', '085678901234', 'Jl. Pasar Minggu No. 8, Jakarta Selatan');

-- Sebagian produk dibuat menipis (stok < stok_minimum) supaya
-- peringatan stok menipis terlihat di dashboard.
INSERT INTO produk (id_kategori, nama_produk, satuan, harga_beli, harga_jual, stok, stok_minimum) VALUES
  (1, 'Biji Kopi Arabika', 'kg', 85000.00, 120000.00, 8, 10),
  (1, 'Biji Kopi Robusta', 'kg', 65000.00, 95000.00, 15, 10),
  (2, 'Susu Full Cream', 'liter', 18000.00, 25000.00, 5, 10),
  (2, 'Susu Kental Manis', 'kaleng', 12000.00, 16000.00, 12, 5),
  (3, 'Gula Pasir', 'kg', 14000.00, 18000.00, 20, 10),
  (3, 'Gula Aren', 'kg', 22000.00, 30000.00, 3, 5),
  (4, 'Biskuit Cokelat', 'pcs', 5000.00, 8000.00, 30, 10),
  (5, 'Gelas Kertas 12 oz', 'pcs', 800.00, 1500.00, 45, 50);

-- Menu jual CONTOH (bisa diubah/ditambah lewat menu Kelola Menu di
-- aplikasi admin, atau langsung di tabel menu). Harganya harga jual
-- ke pelanggan, bukan harga bahan baku.
INSERT INTO menu (nama_menu, kategori, harga, satuan, status) VALUES
  ('Kopi Hitam', 'Kopi Panas', 10000.00, 'gelas', 'tersedia'),
  ('Kopi Susu Panas', 'Kopi Panas', 13000.00, 'gelas', 'tersedia'),
  ('Es Kopi Susu', 'Kopi Dingin', 15000.00, 'gelas', 'tersedia'),
  ('Es Kopi Gula Aren', 'Kopi Dingin', 18000.00, 'gelas', 'tersedia'),
  ('Es Americano', 'Kopi Dingin', 15000.00, 'gelas', 'tersedia'),
  ('Es Latte', 'Kopi Dingin', 20000.00, 'gelas', 'tersedia'),
  ('Matcha Latte', 'Non-Kopi', 18000.00, 'gelas', 'tersedia'),
  ('Cokelat Panas', 'Non-Kopi', 15000.00, 'gelas', 'tersedia'),
  ('Teh Melati', 'Non-Kopi', 8000.00, 'gelas', 'tersedia'),
  ('Es Teh Manis', 'Non-Kopi', 7000.00, 'gelas', 'tersedia'),
  ('Kentang Goreng', 'Makanan', 12000.00, 'porsi', 'tersedia'),
  ('Roti Bakar Cokelat', 'Makanan', 10000.00, 'porsi', 'tersedia');

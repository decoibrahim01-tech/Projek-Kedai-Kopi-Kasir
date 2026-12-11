-- ============================================================
-- Migrasi: tambah menu jual (model "menu saja")
-- Kasir dan menu pelanggan sekarang menjual MENU JADI (mis. Es Kopi
-- Susu), bukan bahan baku dari tabel produk.
--
-- JANGAN import ulang kedai_kopi.sql untuk database yang sudah ada:
-- file itu menghapus dan membuat ulang database beserta datanya.
-- File migrasi ini hanya menambah 3 tabel baru + 12 menu contoh;
-- data yang sudah ada TIDAK dihapus dan TIDAK diubah.
-- Penjualan lama yang tercatat sebagai stok_keluar alasan 'terjual'
-- tetap tersimpan di sana; penjualan baru masuk ke tabel penjualan.
--
-- Cara pakai: phpMyAdmin > pilih database kedai_kopi > Import >
-- pilih file ini. Atau di terminal:
--   mysql -u root < migrasi-menu-jual.sql
-- ============================================================

USE kedai_kopi;

CREATE TABLE IF NOT EXISTS menu (
  id_menu   INT AUTO_INCREMENT PRIMARY KEY,
  nama_menu VARCHAR(50) NOT NULL UNIQUE,
  kategori  VARCHAR(50) NOT NULL DEFAULT 'Kopi',
  harga     DECIMAL(10,2) NOT NULL DEFAULT 0,
  satuan    VARCHAR(15) NOT NULL DEFAULT 'gelas',
  status    ENUM('tersedia','habis') NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS penjualan (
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

CREATE TABLE IF NOT EXISTS detail_penjualan (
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

-- Menu jual CONTOH (INSERT IGNORE: kalau nama menu sudah ada,
-- baris itu dilewati, jadi file ini aman di-import berulang kali).
-- Ubah/tambah menu lewat menu Kelola Menu di aplikasi admin.
INSERT IGNORE INTO menu (nama_menu, kategori, harga, satuan, status) VALUES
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

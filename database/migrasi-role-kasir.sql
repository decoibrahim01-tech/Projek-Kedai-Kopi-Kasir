-- ============================================================
-- Migrasi: tambah role 'kasir' (dipakai teman untuk aplikasi kasir)
-- JANGAN import ulang kedai_kopi.sql untuk database yang sudah ada:
-- file itu menghapus dan membuat ulang database beserta datanya.
-- File migrasi ini hanya mengubah kolom role dan menambah satu
-- akun kasir, data yang sudah ada TIDAK dihapus.
--
-- Cara pakai: phpMyAdmin > pilih database kedai_kopi > Import >
-- pilih file ini. Atau di terminal:
--   mysql -u root < migrasi-role-kasir.sql
-- ============================================================

USE kedai_kopi;

ALTER TABLE pengguna
  MODIFY role ENUM('admin','staf gudang','kasir')
  NOT NULL DEFAULT 'staf gudang';

-- Akun kasir untuk teman (dipegang teman, hanya untuk aplikasi kasir):
--   kasir@kedai.local / kasir123
-- INSERT IGNORE: kalau email sudah ada, perintah ini dilewati saja.
INSERT IGNORE INTO pengguna (nama, email, password, role, status) VALUES
  ('Kasir', 'kasir@kedai.local', '$2y$12$fL1SltG0B73EUJsEfbhdyO4VSCh3HF6q2yHz5XBFNHyO/S1zeYQSu', 'kasir', 'aktif');

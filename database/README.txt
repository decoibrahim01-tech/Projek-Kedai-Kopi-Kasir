Aplikasi kasir ini MEMAKAI database kedai_kopi yang SAMA dengan
versi admin (repo Projek-Kedai-Kopi). File SQL di folder ini adalah
salinan dari repo admin (diperbarui 11 Des 2026).

Buat database baru (belum ada):

  File: database/kedai_kopi.sql
  (phpMyAdmin > Import, atau: mysql -u root < kedai_kopi.sql)

File itu membuat database kedai_kopi dengan tabel-tabelnya dan data
awal (akun admin@kedai.local / staf@kedai.local / kasir@kedai.local,
kategori, pemasok, produk/bahan baku, dan 12 menu jual contoh).

Untuk database yang SUDAH ADA (sudah ada data), jangan import ulang
file di atas — import kedua file migrasi ini, berurutan:

  1. database/migrasi-role-kasir.sql
     (tambah role 'kasir' + akun kasir@kedai.local)
  2. database/migrasi-menu-jual.sql
     (tambah tabel menu, penjualan, dan detail_penjualan
     beserta 12 menu contoh; data lama tidak dihapus)

Penjualan kasir dicatat di tabel penjualan (model "menu saja":
penjualan menu tidak mengurangi stok bahan baku).

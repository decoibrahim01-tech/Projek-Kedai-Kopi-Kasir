# Kedai Kopi — Kasir & Menu Pelanggan

Repo terpisah untuk aplikasi kasir dan menu pelanggan Kedai Kopi
(bagian teman). Dibangun dengan PHP native + MySQL, tanpa framework
dan tanpa CDN eksternal, supaya jalan offline di XAMPP.

Repo admin/gudang ada terpisah:
[Projek-Kedai-Kopi](https://github.com/decoibrahim01-tech/Projek-Kedai-Kopi).

## Bedanya dengan versi admin

Versi admin adalah dashboard manajemen dengan sidebar: kelola produk
(bahan baku), menu jual, kategori, pemasok, pengguna, stok masuk/keluar,
riwayat, dan laporan. Versi ini tampilannya **berbeda total**: navigasi
atas, tema terang (putih-krem dengan aksen hijau dan oranye), kartu
menu, dan layar kasir dua kolom (menu di kiri, keranjang di kanan).

Kasir **tidak** bisa mengubah produk, kategori, pemasok, atau akun —
tidak ada halaman CRUD admin di versi ini. Menu jual dikelola admin
di repo admin (menu Kelola Menu).

## Satu database yang sama — menu jual vs bahan baku

Aplikasi ini memakai database `kedai_kopi` yang **sama** dengan versi
admin.

- Tabel `produk` = **bahan baku gudang** (biji kopi, susu, gula).
  Hanya dikelola di versi admin.
- Tabel `menu` = **menu jual ke pelanggan** (Es Kopi Susu, Kopi
  Hitam, ...). Inilah yang tampil di halaman menu dan dijual di
  kasir.
- Penjualan kasir dicatat di tabel `penjualan` beserta
  `detail_penjualan`-nya. **Model "menu saja": penjualan menu
  tidak mengurangi stok bahan baku** — stok bahan tetap diatur
  lewat stok masuk/keluar gudang di versi admin.

Penjualan lama yang tercatat sebagai `stok_keluar` dengan alasan
`terjual` tetap tersimpan di sana; penjualan baru masuk ke tabel
`penjualan`.

## Fitur

- **Menu pelanggan (tanpa login)** — `index.php`: grid kartu menu
  jual per kategori, filter kategori, pencarian nama, harga, dan
  status Tersedia / Habis.
- **Kasir POS (perlu login)** — `kasir.php`: pilih menu (filter
  kategori + pencarian nama), keranjang (jumlah bisa diubah dengan
  tombol − / +, baris bisa dihapus), total otomatis, metode bayar
  Tunai atau QRIS, input uang tunai, hitung kembalian, tombol Bayar
  dan Bersihkan Keranjang. Pembayaran disimpan dalam satu transaksi
  database: satu baris `penjualan` + `detail_penjualan` per menu,
  harga per baris disimpan saat terjual. Pembayaran ditolak bila
  keranjang kosong, menu sudah habis, atau (untuk tunai) uang kurang.
- **Struk** — `struk.php?id=...`: nomor transaksi
  (`id_penjualan`), tanggal dan jam, kasir, metode bayar, rincian,
  total, tunai, kembalian, tombol cetak, Transaksi Baru, dan
  Riwayat Penjualan.
- **Riwayat penjualan (perlu login)** —
  `riwayat-penjualan.php`: filter tanggal (dari–sampai), cari nomor
  transaksi / nama kasir, filter status, omzet periode (transaksi
  batal tidak dihitung), rincian per transaksi, Lihat Struk, dan
  **Batalkan** transaksi (`batal.php`) — transaksi batal tetap
  tersimpan dengan status Batal.
- **Login/logout** dengan akun pengguna yang sama seperti versi admin
  (`password_hash` / `password_verify`).

## Cara Menjalankan di XAMPP

1. Pastikan Apache dan MySQL di XAMPP sudah berjalan (XAMPP Control
   Panel > Start).
2. Download repo ini (tombol hijau **Code** → **Download ZIP**),
   extract, lalu salin **seluruh folder** hasil extract ke
   `C:\xampp\htdocs\` dengan nama `projek-kedai-kopi-kasir`
   (Windows) atau `/opt/lampp/htdocs/` (Linux).
3. Buat database bila belum ada: buka phpMyAdmin
   (`http://localhost/phpmyadmin`), import file
   `database/kedai_kopi.sql` (menu Import > Choose File). File itu
   membuat database `kedai_kopi`, tabel, dan data awal termasuk
   12 menu contoh dan akun demo.
4. **Untuk database yang sudah ada** (sudah ada data): jangan import
   ulang file di atas — import `database/migrasi-role-kasir.sql`
   (tambah role kasir + akun kasir), lalu
   `database/migrasi-menu-jual.sql` (tambah tabel `menu`,
   `penjualan`, `detail_penjualan` dan 12 menu contoh). Data lama
   tidak dihapus.
5. Buka `http://localhost/projek-kedai-kopi-kasir` di browser.

## Akun Login Kasir

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | admin@kedai.local | admin123 |
| Kasir | kasir@kedai.local | kasir123 |

Akun kasir dipegang teman (hanya untuk aplikasi kasir). Akun staf
gudang tidak bisa masuk kasir, dan akun kasir tidak bisa masuk
aplikasi admin/gudang.

Ganti kata sandi demo ini sebelum dipakai untuk data sungguhan.

## Struktur Folder

```text
projek-kedai-kopi-kasir/
├── index.php                 # menu pelanggan (tanpa login)
├── kasir.php                 # layar POS (perlu login)
├── struk.php                 # struk penjualan by id_penjualan
├── riwayat-penjualan.php     # riwayat + omzet + filter (perlu login)
├── batal.php                 # batalkan transaksi (perlu login)
├── login.php, logout.php
├── config/database.php       # koneksi mysqli (localhost, kedai_kopi, root)
├── includes/                 # auth.php, functions.php, header.php, footer.php
├── database/                 # kedai_kopi.sql + 2 file migrasi
├── assets/css/style.css      # tema terang, kartu menu, layout POS
└── assets/js/app.js          # keranjang, total/kembalian, validasi
```

## Catatan

- File SQL di folder `database/` adalah salinan dari repo admin
  (diperbarui 11 Des 2026). Kalau ada perubahan skema, yang berlaku
  adalah versi di repo admin.
- Harga di struk dan omzet diambil dari `detail_penjualan.harga`
  (harga saat terjual), jadi mengubah harga menu belakangan tidak
  mengubah struk lama.
- Folder harus bernama `projek-kedai-kopi-kasir` karena
  `config`/`header` memakai path absolut `/projek-kedai-kopi-kasir`.
  Kalau disalin dengan nama berbeda, sesuaikan path itu.

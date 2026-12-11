<?php
// Batalkan transaksi penjualan: status diubah menjadi 'batal'.
// Transaksi TIDAK dihapus, supaya tetap bisa ditelusuri di riwayat
// dan tidak dihitung ke omzet. Stok bahan baku tidak berubah karena
// model "menu saja" memang tidak memotong stok bahan.
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
wajib_kasir('login.php');

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_pesan('Transaksi tidak ditemukan.', 'error');
    alihkan('riwayat-penjualan.php');
}

$stmt = $koneksi->prepare('SELECT status FROM penjualan WHERE id_penjualan = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$transaksi) {
    set_pesan('Transaksi tidak ditemukan.', 'error');
    alihkan('riwayat-penjualan.php');
}
if ($transaksi['status'] === 'batal') {
    set_pesan('Transaksi #' . $id . ' sudah dibatalkan sebelumnya.', 'error');
    alihkan('riwayat-penjualan.php');
}

$stmt = $koneksi->prepare("UPDATE penjualan SET status = 'batal' WHERE id_penjualan = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
set_pesan('Transaksi #' . $id . ' berhasil dibatalkan.');
alihkan('riwayat-penjualan.php');

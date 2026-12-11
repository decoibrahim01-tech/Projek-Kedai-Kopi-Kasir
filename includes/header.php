<?php
/**
 * Header + navigasi atas (bukan sidebar, supaya beda dari versi admin).
 * Dipakai semua halaman. Variabel sebelum include:
 *   $judul_halaman (string)
 *   $menu_aktif    (string) - 'menu' | 'kasir' | 'riwayat' | 'masuk'
 */
if (!isset($judul_halaman)) {
    $judul_halaman = 'Menu';
}
if (!isset($menu_aktif)) {
    $menu_aktif = 'menu';
}
$base = '/projek-kedai-kopi-kasir';
$login = sudah_login();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul_halaman) ?> | Kedai Kopi — Kasir &amp; Menu</title>
<link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>
<body>
<header class="nav-atas">
  <div class="nav-dalam">
    <a class="logo" href="<?= $base ?>/index.php">☕ Kedai Kopi</a>
    <nav class="nav-menu">
      <a href="<?= $base ?>/index.php" class="<?= $menu_aktif === 'menu' ? 'aktif' : '' ?>">Menu</a>
      <a href="<?= $base ?>/kasir.php" class="<?= $menu_aktif === 'kasir' ? 'aktif' : '' ?>">Kasir</a>
      <a href="<?= $base ?>/riwayat-penjualan.php" class="<?= $menu_aktif === 'riwayat' ? 'aktif' : '' ?>">Riwayat Penjualan</a>
    </nav>
    <div class="nav-kanan">
      <?php if ($login): ?>
        <span class="nav-pengguna"><?= e(nama_pengguna()) ?> · <?= e(peran_pengguna()) ?></span>
        <a class="tombol tombol-kecil" href="<?= $base ?>/logout.php">Keluar</a>
      <?php else: ?>
        <a class="tombol tombol-kecil" href="<?= $base ?>/login.php">Masuk Kasir</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="wadah">
  <h1><?= e($judul_halaman) ?></h1>
  <?php tampil_pesan(); ?>

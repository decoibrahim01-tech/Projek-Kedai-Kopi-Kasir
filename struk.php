<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
wajib_kasir('login.php');

$id_penjualan = (int) ($_GET['id'] ?? 0);
if ($id_penjualan <= 0) {
    set_pesan('Nomor transaksi tidak valid.', 'error');
    alihkan('kasir.php');
}

$stmt = $koneksi->prepare(
    "SELECT pj.*, pg.nama AS nama_kasir FROM penjualan pj
     JOIN pengguna pg ON pg.id_pengguna = pj.id_pengguna
     WHERE pj.id_penjualan = ? LIMIT 1"
);
$stmt->bind_param('i', $id_penjualan);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$transaksi) {
    set_pesan('Struk tidak ditemukan.', 'error');
    alihkan('kasir.php');
}

$stmt = $koneksi->prepare(
    'SELECT d.jumlah, d.harga, m.nama_menu, m.satuan
     FROM detail_penjualan d JOIN menu m ON m.id_menu = d.id_menu
     WHERE d.id_penjualan = ? ORDER BY d.id_detail'
);
$stmt->bind_param('i', $id_penjualan);
$stmt->execute();
$rincian = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$judul_halaman = 'Struk #' . $id_penjualan;
$menu_aktif = 'kasir';
require_once __DIR__ . '/includes/header.php';
?>
<div class="struk">
  <h2>☕ Kedai Kopi</h2>
  <p class="sub">Struk Penjualan</p>
  <?php if ($transaksi['status'] === 'batal'): ?>
    <p class="pesan-error"><strong>Transaksi ini DIBATALKAN.</strong></p>
  <?php endif; ?>
  <dl class="struk-info">
    <div><dt>No. Transaksi</dt><dd>#<?= (int) $transaksi['id_penjualan'] ?></dd></div>
    <div><dt>Tanggal</dt><dd><?= e(tanggal_id(substr($transaksi['tanggal'], 0, 10))) ?> <?= e(substr($transaksi['tanggal'], 11, 5)) ?></dd></div>
    <div><dt>Kasir</dt><dd><?= e($transaksi['nama_kasir']) ?></dd></div>
    <div><dt>Metode Bayar</dt><dd><?= $transaksi['metode_bayar'] === 'qris' ? 'QRIS' : 'Tunai' ?></dd></div>
  </dl>
  <table class="tabel-keranjang">
    <thead><tr><th>Menu</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
    <tbody>
      <?php foreach ($rincian as $r): ?>
        <tr>
          <td><?= e($r['nama_menu']) ?></td>
          <td><?= (int) $r['jumlah'] ?> <?= e($r['satuan']) ?></td>
          <td><?= rupiah($r['harga']) ?></td>
          <td><?= rupiah((float) $r['harga'] * (int) $r['jumlah']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="total-bar"><span>Total</span><strong><?= rupiah($transaksi['total']) ?></strong></div>
  <?php if ($transaksi['metode_bayar'] === 'tunai'): ?>
  <div class="total-bar"><span>Tunai</span><strong><?= rupiah($transaksi['tunai']) ?></strong></div>
  <div class="total-bar"><span>Kembalian</span><strong><?= rupiah($transaksi['kembalian']) ?></strong></div>
  <?php else: ?>
  <div class="total-bar"><span>QRIS</span><strong><?= rupiah($transaksi['total']) ?></strong></div>
  <?php endif; ?>
  <p class="sub">Terima kasih sudah berbelanja di Kedai Kopi.</p>
</div>
<p class="tombol-struk">
  <button type="button" class="tombol" onclick="window.print()">Cetak Struk</button>
  <a class="tombol tombol-sekunder" href="kasir.php">Transaksi Baru</a>
  <a class="tombol tombol-sekunder" href="riwayat-penjualan.php">Riwayat Penjualan</a>
</p>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

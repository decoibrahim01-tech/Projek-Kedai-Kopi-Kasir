<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
wajib_kasir('login.php');

$hari_ini = date('Y-m-d');
$dari = trim($_GET['dari'] ?? $hari_ini);
$sampai = trim($_GET['sampai'] ?? $hari_ini);
$cari = trim($_GET['cari'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

// Validasi tanggal sederhana; kalau tidak valid, kembali ke hari ini.
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $dari = $hari_ini;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $sampai = $hari_ini;
}
if ($sampai < $dari) {
    $sampai = $dari;
}

$syarat = ['DATE(pj.tanggal) BETWEEN ? AND ?'];
$param = [$dari, $sampai];
$tipe = 'ss';
if ($cari !== '') {
    if (ctype_digit($cari)) {
        $syarat[] = '(pj.id_penjualan = ? OR pg.nama LIKE ?)';
        $param[] = (int) $cari;
        $param[] = '%' . $cari . '%';
        $tipe .= 'is';
    } else {
        $syarat[] = 'pg.nama LIKE ?';
        $param[] = '%' . $cari . '%';
        $tipe .= 's';
    }
}
if ($status_filter === 'selesai' || $status_filter === 'batal') {
    $syarat[] = 'pj.status = ?';
    $param[] = $status_filter;
    $tipe .= 's';
}
$where = 'WHERE ' . implode(' AND ', $syarat);

$stmt = $koneksi->prepare(
    "SELECT pj.*, pg.nama AS nama_kasir FROM penjualan pj
     JOIN pengguna pg ON pg.id_pengguna = pj.id_pengguna
     $where ORDER BY pj.id_penjualan DESC"
);
$stmt->bind_param($tipe, ...$param);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$detail_per_transaksi = [];
$omzet = 0.0;
$jumlah_batal = 0;
if ($transaksi) {
    $ids = array_column($transaksi, 'id_penjualan');
    $tempat = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $koneksi->prepare(
        "SELECT d.id_penjualan, d.jumlah, d.harga, m.nama_menu, m.satuan
         FROM detail_penjualan d JOIN menu m ON m.id_menu = d.id_menu
         WHERE d.id_penjualan IN ($tempat) ORDER BY d.id_detail"
    );
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $d) {
        $detail_per_transaksi[(int) $d['id_penjualan']][] = $d;
    }
    $stmt->close();
    foreach ($transaksi as $t) {
        if ($t['status'] === 'selesai') {
            $omzet += (float) $t['total'];
        } else {
            $jumlah_batal++;
        }
    }
}

$judul_halaman = 'Riwayat Penjualan';
$menu_aktif = 'riwayat';
require_once __DIR__ . '/includes/header.php';
?>
<p class="sub">Penjualan menu jadi (bukan bahan baku). Transaksi yang dibatalkan tetap tersimpan, tapi tidak dihitung ke omzet.</p>

<form class="filter-bar" method="get" action="riwayat-penjualan.php">
  <label for="dari">Dari</label>
  <input type="date" id="dari" name="dari" value="<?= e($dari) ?>">
  <label for="sampai">Sampai</label>
  <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
  <input type="search" name="cari" placeholder="Cari no. transaksi / nama kasir…" value="<?= e($cari) ?>">
  <select name="status">
    <option value="">Semua status</option>
    <option value="selesai" <?= $status_filter === 'selesai' ? 'selected' : '' ?>>Selesai</option>
    <option value="batal" <?= $status_filter === 'batal' ? 'selected' : '' ?>>Batal</option>
  </select>
  <button type="submit" class="tombol tombol-kecil">Tampilkan</button>
  <a class="tombol tombol-kecil tombol-sekunder" href="riwayat-penjualan.php">Hari Ini</a>
</form>

<div class="kartu-stat">
  <div><span>Omzet (<?= e(tanggal_id($dari)) ?> – <?= e(tanggal_id($sampai)) ?>)</span><strong><?= rupiah($omzet) ?></strong></div>
  <div><span>Transaksi</span><strong><?= count($transaksi) ?></strong></div>
  <div><span>Dibatalkan</span><strong><?= $jumlah_batal ?></strong></div>
</div>

<?php if (!$transaksi): ?>
  <p>Belum ada penjualan pada periode ini.</p>
<?php else: ?>
  <?php foreach ($transaksi as $t): ?>
    <article class="kartu-transaksi">
      <header>
        <strong>#<?= (int) $t['id_penjualan'] ?></strong>
        <span><?= e(substr($t['tanggal'], 0, 10)) ?> <?= e(substr($t['tanggal'], 11, 5)) ?></span>
        <span><?= e($t['nama_kasir']) ?></span>
        <span><?= $t['metode_bayar'] === 'qris' ? 'QRIS' : 'Tunai' ?></span>
        <?php if ($t['status'] === 'batal'): ?>
        <span class="badge badge-bahaya">Batal</span>
        <?php endif; ?>
        <strong><?= rupiah($t['total']) ?></strong>
        <a class="tombol tombol-kecil" href="struk.php?id=<?= (int) $t['id_penjualan'] ?>">Lihat Struk</a>
        <?php if ($t['status'] === 'selesai'): ?>
        <a class="tombol tombol-kecil tombol-bahaya" href="batal.php?id=<?= (int) $t['id_penjualan'] ?>"
           onclick="return confirm('Batalkan transaksi #<?= (int) $t['id_penjualan'] ?>? Transaksi tetap tersimpan sebagai Batal dan tidak dihitung ke omzet.')">Batalkan</a>
        <?php endif; ?>
      </header>
      <ul>
        <?php foreach ($detail_per_transaksi[(int) $t['id_penjualan']] ?? [] as $d): ?>
          <li><?= e($d['nama_menu']) ?> — <?= (int) $d['jumlah'] ?> <?= e($d['satuan']) ?> × <?= rupiah($d['harga']) ?> = <?= rupiah((float) $d['harga'] * (int) $d['jumlah']) ?></li>
        <?php endforeach; ?>
      </ul>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

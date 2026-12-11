<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Filter kategori dan pencarian nama (boleh tanpa login).
// Yang ditampilkan adalah MENU JUAL (tabel menu), bukan bahan baku
// dari tabel produk.
$kategori_aktif = trim($_GET['kategori'] ?? '');
$q = trim($_GET['q'] ?? '');

$kategori = $koneksi->query('SELECT DISTINCT kategori FROM menu ORDER BY kategori');
$daftar_kategori = $kategori->fetch_all(MYSQLI_ASSOC);

$sql = 'SELECT * FROM menu WHERE 1 = 1';
$param = [];
$tipe = '';
if ($kategori_aktif !== '') {
    $sql .= ' AND kategori = ?';
    $param[] = $kategori_aktif;
    $tipe .= 's';
}
if ($q !== '') {
    $sql .= ' AND nama_menu LIKE ?';
    $param[] = '%' . $q . '%';
    $tipe .= 's';
}
$sql .= ' ORDER BY kategori, nama_menu';
$stmt = $koneksi->prepare($sql);
if ($param) {
    $stmt->bind_param($tipe, ...$param);
}
$stmt->execute();
$menu = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$judul_halaman = 'Menu Kedai Kopi';
$menu_aktif = 'menu';
require_once __DIR__ . '/includes/header.php';
?>
<p class="sub">Lihat menu, harga, dan ketersediaan. Pemesanan dilayani di kasir.</p>

<form class="filter-bar" method="get" action="index.php">
  <input type="search" name="q" placeholder="Cari nama menu…" value="<?= e($q) ?>">
  <button type="submit" class="tombol tombol-kecil">Cari</button>
  <?php if ($q !== '' || $kategori_aktif !== ''): ?>
    <a class="tombol tombol-kecil tombol-sekunder" href="index.php">Reset</a>
  <?php endif; ?>
</form>

<div class="chip-bar">
  <a class="chip <?= $kategori_aktif === '' ? 'aktif' : '' ?>" href="index.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">Semua</a>
  <?php foreach ($daftar_kategori as $kat): ?>
    <a class="chip <?= $kategori_aktif === $kat['kategori'] ? 'aktif' : '' ?>"
       href="index.php?kategori=<?= urlencode($kat['kategori']) ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"><?= e($kat['kategori']) ?></a>
  <?php endforeach; ?>
</div>

<?php if (!$menu): ?>
  <p>Tidak ada menu yang cocok dengan pencarian Anda.</p>
<?php else: ?>
<div class="grid-produk">
  <?php foreach ($menu as $m): ?>
    <?php $habis = $m['status'] === 'habis'; ?>
    <article class="kartu-produk<?= $habis ? ' habis' : '' ?>">
      <div class="kartu-kategori"><?= e($m['kategori']) ?></div>
      <h2><?= e($m['nama_menu']) ?></h2>
      <div class="kartu-harga"><?= rupiah($m['harga']) ?> <span>/ <?= e($m['satuan']) ?></span></div>
      <?php if ($habis): ?>
        <span class="badge badge-habis">Habis</span>
      <?php else: ?>
        <span class="badge badge-aman">Tersedia</span>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

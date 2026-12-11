<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
wajib_kasir('login.php');

$error = '';

// ---- Proses pembayaran (POST) ----
// Yang dijual adalah MENU JADI (tabel menu), bukan bahan baku (tabel produk).
// Model "menu saja": penjualan tidak mengurangi stok bahan baku.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $menu_ids = (array) ($_POST['id_menu'] ?? []);
    $jumlahs = (array) ($_POST['jumlah'] ?? []);
    $metode = $_POST['metode_bayar'] ?? 'tunai';
    $tunai = (float) ($_POST['tunai'] ?? 0);

    if ($metode !== 'tunai' && $metode !== 'qris') {
        $metode = 'tunai';
    }

    // Gabungkan baris duplikat per menu.
    $keranjang = [];
    foreach ($menu_ids as $i => $id_menu) {
        $id_menu = (int) $id_menu;
        $jumlah = (int) ($jumlahs[$i] ?? 0);
        if ($id_menu <= 0 || $jumlah <= 0) {
            continue;
        }
        $keranjang[$id_menu] = ($keranjang[$id_menu] ?? 0) + $jumlah;
    }

    if (empty($keranjang)) {
        $error = 'Keranjang masih kosong. Pilih minimal satu menu.';
    } elseif ($metode === 'tunai' && $tunai < 0) {
        $error = 'Uang tunai tidak boleh negatif.';
    } else {
        // Harga diambil dari database, bukan dari kiriman klien.
        $tempat = implode(',', array_fill(0, count($keranjang), '?'));
        $stmt = $koneksi->prepare(
            "SELECT id_menu, nama_menu, harga, satuan, status FROM menu WHERE id_menu IN ($tempat)"
        );
        $stmt->bind_param(str_repeat('i', count($keranjang)), ...array_keys($keranjang));
        $stmt->execute();
        $hasil = $stmt->get_result();
        $menu_db = [];
        while ($m = $hasil->fetch_assoc()) {
            $menu_db[(int) $m['id_menu']] = $m;
        }
        $stmt->close();

        $total = 0.0;
        foreach ($keranjang as $id_menu => $jumlah) {
            if (!isset($menu_db[$id_menu])) {
                $error = 'Ada menu yang tidak ditemukan. Periksa kembali keranjang Anda.';
                break;
            }
            if ($menu_db[$id_menu]['status'] !== 'tersedia') {
                $error = 'Menu ' . $menu_db[$id_menu]['nama_menu'] . ' sudah habis.';
                break;
            }
            $total += (float) $menu_db[$id_menu]['harga'] * $jumlah;
        }
        if ($error === '') {
            if ($metode === 'qris') {
                // QRIS: dibayar pas, tidak ada tunai dan tidak ada kembalian.
                $tunai = $total;
                $kembalian = 0.0;
            } else {
                if ($tunai < $total) {
                    $error = 'Uang tunai kurang: total ' . rupiah($total) . ', tunai ' . rupiah($tunai) . '.';
                } else {
                    $kembalian = $tunai - $total;
                }
            }
        }
    }

    if ($error === '') {
        $koneksi->begin_transaction();
        try {
            $stmt = $koneksi->prepare(
                'INSERT INTO penjualan (id_pengguna, metode_bayar, total, tunai, kembalian, status)
                 VALUES (?, ?, ?, ?, ?, \'selesai\')'
            );
            $stmt->bind_param('isddd', $_SESSION['id_pengguna'], $metode, $total, $tunai, $kembalian);
            $stmt->execute();
            $id_penjualan = $koneksi->insert_id;
            $stmt->close();

            $stmt_detail = $koneksi->prepare(
                'INSERT INTO detail_penjualan (id_penjualan, id_menu, jumlah, harga) VALUES (?, ?, ?, ?)'
            );
            foreach ($keranjang as $id_menu => $jumlah) {
                $harga = (float) $menu_db[$id_menu]['harga'];
                $stmt_detail->bind_param('iiid', $id_penjualan, $id_menu, $jumlah, $harga);
                $stmt_detail->execute();
            }
            $stmt_detail->close();
            $koneksi->commit();
            alihkan('struk.php?id=' . $id_penjualan);
        } catch (Exception $e) {
            $koneksi->rollback();
            error_log('Pembayaran kasir gagal: ' . $e->getMessage());
            $error = 'Pembayaran gagal disimpan. Silakan coba lagi.';
        }
    }
}

// ---- Data untuk layar kasir ----
$menu = $koneksi->query(
    "SELECT id_menu, nama_menu, kategori, harga, satuan, status FROM menu
     WHERE status = 'tersedia' ORDER BY kategori, nama_menu"
)->fetch_all(MYSQLI_ASSOC);

$kategori_menu = [];
foreach ($menu as $m) {
    if (!in_array($m['kategori'], $kategori_menu, true)) {
        $kategori_menu[] = $m['kategori'];
    }
}

$judul_halaman = 'Kasir';
$menu_aktif = 'kasir';
require_once __DIR__ . '/includes/header.php';
?>
<?php if ($error): ?><div class="pesan-error"><?= e($error) ?></div><?php endif; ?>

<div class="pos">
  <section class="pos-menu">
    <input type="search" id="cari-produk" placeholder="Cari menu di kasir…" aria-label="Cari menu">
    <div class="chip-bar" id="chip-kategori">
      <button type="button" class="chip aktif" data-kategori="">Semua</button>
      <?php foreach ($kategori_menu as $kat): ?>
      <button type="button" class="chip" data-kategori="<?= e($kat) ?>"><?= e($kat) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="grid-produk grid-kasir" id="daftar-produk">
      <?php foreach ($menu as $m): ?>
        <article class="kartu-produk kartu-kasir"
                 data-nama="<?= e(strtolower($m['nama_menu'])) ?>"
                 data-kategori="<?= e($m['kategori']) ?>">
          <div class="kartu-kategori"><?= e($m['kategori']) ?></div>
          <h2><?= e($m['nama_menu']) ?></h2>
          <div class="kartu-harga"><?= rupiah($m['harga']) ?> <span>/ <?= e($m['satuan']) ?></span></div>
          <button type="button" class="tombol tombol-kecil tambah-ke-keranjang"
                  data-id="<?= (int) $m['id_menu'] ?>">
            + Tambah
          </button>
        </article>
      <?php endforeach; ?>
      <?php if (!$menu): ?>
        <p>Belum ada menu yang tersedia. Tambah menu lewat Kelola Menu di aplikasi admin.</p>
      <?php endif; ?>
    </div>
  </section>

  <aside class="pos-keranjang">
    <h2>Keranjang</h2>
    <form id="form-bayar" method="post" action="kasir.php">
      <div id="input-keranjang"></div>
      <table class="tabel-keranjang">
        <thead><tr><th>Menu</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
        <tbody id="isi-keranjang">
          <tr class="keranjang-kosong"><td colspan="4">Keranjang masih kosong.</td></tr>
        </tbody>
      </table>
      <div class="total-bar">
        <span>Total</span>
        <strong id="total-harga">Rp 0</strong>
      </div>
      <label>Metode Bayar</label>
      <div class="pilihan-bayar">
        <label><input type="radio" name="metode_bayar" value="tunai" checked> Tunai</label>
        <label><input type="radio" name="metode_bayar" value="qris"> QRIS</label>
      </div>
      <div id="blok-tunai">
        <label for="tunai">Uang Tunai (Rp)</label>
        <input type="number" id="tunai" name="tunai" min="0" step="1" value="0" required>
      </div>
      <div class="total-bar">
        <span>Kembalian</span>
        <strong id="kembalian">Rp 0</strong>
      </div>
      <p id="peringatan-tunai" class="peringatan-kecil" hidden>Uang tunai kurang dari total.</p>
      <button type="submit" id="tombol-bayar" class="tombol tombol-lebar" disabled>Bayar</button>
      <button type="button" id="tombol-bersihkan" class="tombol tombol-sekunder tombol-lebar">Bersihkan Keranjang</button>
    </form>
  </aside>
</div>

<script>
  // Data menu untuk keranjang (harga dari database).
  window.MENU_KASIR = <?= json_encode(array_map(function ($m) {
      return [
          'id' => (int) $m['id_menu'],
          'nama' => $m['nama_menu'],
          'harga' => (float) $m['harga'],
          'satuan' => $m['satuan'],
      ];
  }, $menu), JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

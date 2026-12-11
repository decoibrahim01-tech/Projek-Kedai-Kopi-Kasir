<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
if (sudah_login()) {
    if (($_SESSION['role'] ?? '') === 'staf gudang') {
        // Akun staf gudang (Dc) nyasar ke aplikasi kasir: kosongkan
        // sesinya supaya tidak bolak-balik kasir <-> login.
        $_SESSION = [];
        session_destroy();
        session_start();
        $error = 'Akun staf gudang tidak bisa masuk kasir. Gunakan akun kasir.';
    } else {
        alihkan('kasir.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = $koneksi->prepare(
            'SELECT id_pengguna, nama, email, password, role, status FROM pengguna WHERE email = ? LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $pengguna = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pengguna || !password_verify($password, $pengguna['password'])) {
            $error = 'Email atau kata sandi salah.';
        } elseif ($pengguna['status'] !== 'aktif') {
            $error = 'Akun Anda nonaktif. Hubungi admin.';
        } elseif ($pengguna['role'] === 'staf gudang') {
            // Staf gudang dipegang Dc di aplikasi admin/gudang, bukan di kasir.
            $error = 'Akun staf gudang tidak bisa masuk kasir. Gunakan akun kasir.';
        } else {
            session_regenerate_id(true);
            $_SESSION['id_pengguna'] = (int) $pengguna['id_pengguna'];
            $_SESSION['nama'] = $pengguna['nama'];
            $_SESSION['email'] = $pengguna['email'];
            $_SESSION['role'] = $pengguna['role'];
            alihkan('kasir.php');
        }
    }
}

$judul_halaman = 'Masuk Kasir';
$menu_aktif = 'masuk';
require_once __DIR__ . '/includes/header.php';
?>
<?php if ($error): ?><div class="pesan-error"><?= e($error) ?></div><?php endif; ?>
<div class="login-kartu">
  <p class="sub">Masuk untuk membuka kasir dan riwayat penjualan.</p>
  <form method="post" action="login.php" data-validasi>
    <div class="form">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required
             value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@kedai.local">
      <label for="password">Kata Sandi</label>
      <input type="password" id="password" name="password" required placeholder="Kata sandi Anda">
      <button type="submit" class="tombol tombol-lebar">Masuk</button>
    </div>
  </form>
  <div class="akun-demo">
    <strong>Akun demo:</strong><br>
    Admin — admin@kedai.local / admin123<br>
    Kasir — kasir@kedai.local / kasir123<br>
    Staf gudang tidak bisa masuk kasir.
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

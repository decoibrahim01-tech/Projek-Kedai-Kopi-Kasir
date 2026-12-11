<?php
/**
 * Session dan cek login untuk versi kasir.
 * Sertakan file ini di awal setiap halaman yang butuh login,
 * SETELAH session_start() dan SETELAH config + functions dimuat.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** True jika ada pengguna yang login. */
function sudah_login(): bool
{
    return !empty($_SESSION['id_pengguna']);
}

/** True jika pengguna yang login adalah kasir. */
function adalah_kasir(): bool
{
    return !empty($_SESSION['role']) && $_SESSION['role'] === 'kasir';
}

/** True jika pengguna yang login adalah admin. */
function adalah_admin(): bool
{
    return !empty($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/** True jika pengguna boleh memakai kasir: role kasir, atau admin (pengawas). */
function boleh_kasir(): bool
{
    return adalah_kasir() || adalah_admin();
}

/** Wajib login; $ke_login adalah path relatif ke login.php dari halaman pemanggil.
 *  Staf gudang DITOLAK di aplikasi kasir: gudang dipegang Dc di aplikasi
 *  admin/gudang, kasir dipegang teman. Admin tetap boleh masuk kasir. */
function wajib_login_rel(string $ke_login): void
{
    if (!sudah_login()) {
        header('Location: ' . $ke_login);
        exit;
    }
    if (!boleh_kasir()) {
        set_pesan('Akun staf gudang tidak bisa masuk kasir. Gunakan akun kasir.', 'error');
        header('Location: ' . $ke_login);
        exit;
    }
}

/** Wajib boleh memakai kasir (kasir atau admin). */
function wajib_kasir(string $ke_login = 'login.php'): void
{
    wajib_login_rel($ke_login);
    if (!boleh_kasir()) {
        set_pesan('Halaman kasir hanya untuk akun kasir dan admin.', 'error');
        header('Location: index.php');
        exit;
    }
}

/** Nama pengguna yang sedang login (untuk tampilan). */
function nama_pengguna(): string
{
    return $_SESSION['nama'] ?? 'Pengguna';
}

/** Role pengguna yang sedang login. */
function peran_pengguna(): string
{
    return $_SESSION['role'] ?? '-';
}

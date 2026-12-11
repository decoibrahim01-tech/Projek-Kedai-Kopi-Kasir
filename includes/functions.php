<?php
/**
 * Helper umum: escape output, format rupiah, tanggal, dan
 * status stok. Dipakai di semua halaman.
 */

/** Escape output HTML (mencegah XSS). */
function e($nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Format angka menjadi Rupiah, contoh: Rp 85.000 */
function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/** Format tanggal YYYY-MM-DD menjadi 23 Nov 2026. */
function tanggal_id($tanggal): string
{
    if (!$tanggal) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return e($tanggal);
    }
    return (int) date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/** True jika stok di bawah batas minimum. */
function stok_menipis(int $stok, int $stok_minimum): bool
{
    return $stok < $stok_minimum;
}

/** Pesan flash (sekali tampil, disimpan di session). */
function set_pesan(string $teks, string $tipe = 'sukses'): void
{
    $_SESSION['pesan'] = ['teks' => $teks, 'tipe' => $tipe];
}

function tampil_pesan(): void
{
    if (!empty($_SESSION['pesan'])) {
        $pesan = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
        $kelas = $pesan['tipe'] === 'error' ? 'pesan-error' : 'pesan-sukses';
        echo '<div class="' . $kelas . '">' . e($pesan['teks']) . '</div>';
    }
}

/** Redirect + berhenti. */
function alihkan(string $url): void
{
    header('Location: ' . $url);
    exit;
}

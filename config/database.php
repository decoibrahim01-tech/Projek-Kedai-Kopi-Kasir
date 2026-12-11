<?php
/**
 * Koneksi database MySQL (mysqli) - standar XAMPP.
 * Host: localhost, database: kedai_kopi, user: root, tanpa password.
 * Database kedai_kopi dipakai BERSAMA dengan versi admin
 * (~/workspace/projek-kedai-kopi). Jangan ubah nama database,
 * nama tabel, atau nama kolom.
 */

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'kedai_kopi';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Jangan tampilkan detail error ke pengguna; catat ke log server.
    error_log('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    die('Tidak dapat terhubung ke database. Pastikan MySQL di XAMPP sudah berjalan dan database kedai_kopi sudah di-import (lihat README.md).');
}

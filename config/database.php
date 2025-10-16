<?php
/*
 * File: config/database.php
 * Deskripsi: Konfigurasi untuk koneksi ke database MySQL.
 */

// Pengaturan Database
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Ganti dengan username database Anda
define('DB_PASSWORD', ''); // Ganti dengan password database Anda
define('DB_NAME', 'elskanza_db'); // Ganti dengan nama database Anda

// Membuat koneksi ke database
$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Cek koneksi
if ($mysqli->connect_error) {
    die("Koneksi database gagal: " . $mysqli->connect_error);
}

// Mengatur charset ke utf8mb4 untuk dukungan karakter yang lebih baik
$mysqli->set_charset("utf8mb4");
?>

<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_perpustakaan');
define('DENDA_PER_HARI', 1000);

$koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($koneksi->connect_error) {
    die("<div style='font-family:sans-serif;padding:30px;color:red;'>
        <b>Koneksi DB gagal:</b> " . $koneksi->connect_error . "
        <br><small>Pastikan XAMPP MySQL berjalan dan database sudah diimport.</small></div>");
}
$koneksi->set_charset('utf8mb4');

// Pastikan tabel remember_tokens ada
mysqli_query($koneksi,
    "CREATE TABLE IF NOT EXISTS remember_tokens (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        id_user    INT NOT NULL,
        token      VARCHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

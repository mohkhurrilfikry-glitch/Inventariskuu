<?php
// Ganti dengan data dari Control Panel InfinityFree kamu
$host = "sql313.infinityfree.com"; // Ganti 'sqlXXX' sesuai dengan MySQL Host di Control Panel kamu (misal: sql313.infinityfree.com)
$user = "if0_42104108";            // Username database kamu
$pass = "DNmRXk945DF";    // Masukkan password akun hosting/vPanel kamu di sini
$db   = "if0_42104108_db_inventori"; // Nama database kamu

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
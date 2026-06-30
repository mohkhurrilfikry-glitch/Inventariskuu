<?php
session_start();

// 1. Memanggil koneksi database
require 'koneksi.php';

// 2. Mengecek apakah ada ID yang dikirim melalui URL
if (isset($_GET['id'])) {
    // Menangkap ID dan mencegah SQL Injection
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // 3. Menjalankan Query Hapus Data di tabel barang
    $query = "DELETE FROM barang WHERE id = '$id'";
    $eksekusi = mysqli_query($conn, $query);

    // 4. Mengecek apakah proses hapus berhasil
    // Jika berhasil atau gagal, simpan statusnya ke dalam Session
    if ($eksekusi && mysqli_affected_rows($conn) > 0) {
        $_SESSION['notif_hapus'] = 'sukses';
    } else {
        $_SESSION['notif_hapus'] = 'gagal';
    }
}

// 5. Langsung arahkan kembali ke halaman kelola.php (Daftar Barang)
// Notifikasi SweetAlert akan dimunculkan oleh file kelola.php berdasarkan Session di atas
header("Location: kelola.php");
exit();
?>
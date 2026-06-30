<?php
session_start();
require 'koneksi.php';

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Ambil data jumlah masuk sebelum dihapus agar stok utama bisa dikurangi
    $cek_data = mysqli_query($conn, "SELECT id_barang, jumlah_masuk FROM barang_masuk WHERE id = '$id'");
    
    if (mysqli_num_rows($cek_data) > 0) {
        $row = mysqli_fetch_assoc($cek_data);
        $id_barang = $row['id_barang'];
        $jumlah_masuk = $row['jumlah_masuk'];

        // Hapus data dari riwayat
        $hapus = mysqli_query($conn, "DELETE FROM barang_masuk WHERE id = '$id'");
        
        // Sesuaikan kembali (kurangi) stok di tabel barang
        $update_stok = mysqli_query($conn, "UPDATE barang SET jumlah = jumlah - $jumlah_masuk WHERE id = '$id_barang'");

        // Set pesan session untuk ditangkap di barang_masuk.php
        if ($hapus && $update_stok) {
            $_SESSION['notif_hapus'] = 'sukses';
        } else {
            $_SESSION['notif_hapus'] = 'gagal';
        }
    }
}

// Langsung kembalikan ke halaman barang masuk tanpa membuat halaman kosong
header("Location: barang_masuk.php");
exit();
?>
<?php
session_start();
require 'koneksi.php';

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Ambil data jumlah keluar sebelum dihapus agar stok utama bisa dikembalikan (ditambah)
    $cek_data = mysqli_query($conn, "SELECT id_barang, jumlah_keluar FROM barang_keluar WHERE id = '$id'");
    
    if (mysqli_num_rows($cek_data) > 0) {
        $row = mysqli_fetch_assoc($cek_data);
        $id_barang = $row['id_barang'];
        $jumlah_keluar = $row['jumlah_keluar'];

        // Kembalikan stok barang (Stok saat ini + jumlah barang yang batal keluar)
        $kembalikan_stok = mysqli_query($conn, "UPDATE barang SET jumlah = jumlah + $jumlah_keluar WHERE id = '$id_barang'");

        // Jika stok berhasil dikembalikan, hapus data dari riwayat
        if ($kembalikan_stok) {
            $hapus = mysqli_query($conn, "DELETE FROM barang_keluar WHERE id = '$id'");
            
            if ($hapus) {
                $_SESSION['notif_hapus'] = 'sukses';
            } else {
                $_SESSION['notif_hapus'] = 'gagal';
            }
        } else {
            $_SESSION['notif_hapus'] = 'gagal';
        }
    }
}

// Langsung kembalikan ke halaman barang keluar tanpa membuat halaman kosong
header("Location: barang_keluar.php");
exit();
?>
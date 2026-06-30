<?php
session_start();
require 'koneksi.php';

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    $hapus = mysqli_query($conn, "DELETE FROM kategori WHERE id_kategori = '$id'");
    
    if ($hapus) {
        $_SESSION['notif_hapus'] = 'sukses';
    } else {
        $_SESSION['notif_hapus'] = 'gagal';
    }
}

header("Location: kategori.php");
exit();
?>
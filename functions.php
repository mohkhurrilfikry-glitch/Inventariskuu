<?php
include 'koneksi.php';

function query($query) {
    global $conn;
    $result = mysqli_query($conn, $query);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function tambah($data) {
    global $conn;
    $kode = htmlspecialchars($data["kode_barang"]);
    $nama = htmlspecialchars($data["nama_barang"]);
    $kategori = $data["kategori"];
    $jumlah = $data["jumlah"];
    $satuan = $data["satuan"];
    $kondisi = $data["kondisi"];
    $tgl = $data["tgl_masuk"];

    $query = "INSERT INTO barang VALUES ('', '$kode', '$nama', '$kategori', '$jumlah', '$satuan', '$kondisi', '$tgl', 'default.png')";
    mysqli_query($conn, $query);
    return mysqli_affected_rows($conn);
}
?>
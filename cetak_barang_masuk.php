<?php
session_start();
require 'koneksi.php';

// Menyetel Zona Waktu ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

// Memastikan nilai tanggal yang diambil tidak berupa string kosong (empty string)
$tgl_mulai = !empty($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : date('Y-m-01');
$tgl_selesai = !empty($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : date('Y-m-d');

// Menggunakan fungsi DATE() pada database agar mengabaikan jam/waktu, dan hanya fokus pada tanggal
$query_cetak = "SELECT barang_masuk.*, barang.nama_barang, barang.kategori, barang.jumlah AS stok_sekarang 
                FROM barang_masuk 
                JOIN barang ON barang_masuk.id_barang = barang.id 
                WHERE DATE(barang_masuk.tgl_masuk) >= '$tgl_mulai' 
                  AND DATE(barang_masuk.tgl_masuk) <= '$tgl_selesai'
                ORDER BY barang_masuk.tgl_masuk ASC";
                
$data = mysqli_query($conn, $query_cetak);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Barang Masuk (<?= date('d-m-Y', strtotime($tgl_mulai)); ?> s/d <?= date('d-m-Y', strtotime($tgl_selesai)); ?>)</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            color: #333;
            margin: 30px;
            background-color: #fff;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px double #333;
            padding-bottom: 15px;
        }
        .header h2 {
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: #666;
        }
        .info-periode {
            margin-bottom: 20px;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        table th, table td {
            border: 1px solid #333;
            padding: 10px 12px;
            font-size: 13px;
            text-align: left;
        }
        table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }
        
        /* Tanda Tangan */
        .ttd-container {
            margin-top: 50px;
            float: right;
            text-align: center;
            width: 250px;
        }
        .ttd-container p { margin: 0; font-size: 14px; }
        .ttd-space { height: 80px; }
        
        /* Pengaturan Otomatis Print saat Halaman Terbuka */
        @media print {
            body { margin: 15px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="header">
        <h2>E-INVENTARIS MANAGEMENT SYSTEM</h2>
        <p>Laporan Resmi Riwayat Transaksi Penambahan Aset / Barang Masuk</p>
    </div>

    <div class="info-periode">
        <strong>Periode Laporan:</strong> <?= date('d M Y', strtotime($tgl_mulai)); ?> s/d <?= date('d M Y', strtotime($tgl_selesai)); ?><br>
        <strong>Dicetak Pada:</strong> <?= date('d M Y H:i'); ?> WIB
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th width="12%" class="text-center">Stok Awal</th>
                <th width="15%" class="text-center">Tanggal Masuk</th>
                <th width="12%" class="text-center">Jumlah Masuk</th>
                <th>Keterangan / Sumber</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $total_masuk_all = 0;
            if(mysqli_num_rows($data) > 0) :
                while($row = mysqli_fetch_assoc($data)) : 
                    $stok_awal_riwayat = $row['stok_sekarang'] - $row['jumlah_masuk'];
                    if($stok_awal_riwayat < 0) $stok_awal_riwayat = 0;
                    $total_masuk_all += $row['jumlah_masuk'];
            ?>
            <tr>
                <td class="text-center"><?= $no++; ?></td>
                <td class="text-bold"><?= $row['nama_barang']; ?></td>
                <td><?= $row['kategori']; ?></td>
                <td class="text-center"><?= $stok_awal_riwayat; ?></td>
                <td class="text-center"><?= date('d F Y', strtotime($row['tgl_masuk'])); ?></td>
                <td class="text-center text-bold">+ <?= $row['jumlah_masuk']; ?></td>
                <td><?= $row['keterangan'] ? $row['keterangan'] : '-'; ?></td>
            </tr>
            <?php 
                endwhile;
            else:
            ?>
            <tr>
                <td colspan="7" class="text-center" style="color: #888; font-style: italic; padding: 20px;">Tidak ada data barang masuk pada periode tanggal ini.</td>
            </tr>
            <?php endif; ?>
            
            <?php if(mysqli_num_rows($data) > 0) : ?>
            <tr>
                <td colspan="5" class="text-bold" style="text-align: right; background-color: #f9f9f9;">TOTAL BARANG MASUK :</td>
                <td class="text-center text-bold" style="background-color: #f9f9f9; color: #198754;">+ <?= $total_masuk_all; ?></td>
                <td style="background-color: #f9f9f9;"></td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="ttd-container">
        <p>Bojonegoro, <?= date('d M Y'); ?></p>
        <p>Petugas Inventaris Gudang,</p>
        <div class="ttd-space"></div>
        <p class="text-bold" style="text-decoration: underline;">( Admin Gudang )</p>
    </div>

    <script>
        window.print();
    </script>

</body>
</html>
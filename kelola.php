<?php
session_start();
require 'koneksi.php';

// ==========================================
// 1. LOGIKA UNTUK MENGHAPUS BARANG (DENGAN PENGECEKAN RIWAYAT)
// ==========================================
if (isset($_GET['hapus_barang'])) {
    $id_barang = mysqli_real_escape_string($conn, $_GET['hapus_barang']);

    // 1. Cek apakah barang memiliki riwayat di Barang Masuk
    $cek_masuk = mysqli_query($conn, "SELECT id FROM barang_masuk WHERE id_barang = '$id_barang' LIMIT 1");
   
    // 2. Cek apakah barang memiliki riwayat di Barang Keluar
    $cek_keluar = mysqli_query($conn, "SELECT id FROM barang_keluar WHERE id_barang = '$id_barang' LIMIT 1");

    // 3. Validasi: Jika ada riwayat di salah satu tabel, tolak penghapusan
    if (mysqli_num_rows($cek_masuk) > 0 || mysqli_num_rows($cek_keluar) > 0) {
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Gagal Menghapus!',
                text: 'Barang tidak bisa dihapus karena sudah memiliki riwayat transaksi di Barang Masuk atau Barang Keluar.',
                icon: 'error',
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#0d6efd'
            }).then(() => {
                window.location.href = 'kelola.php';
            });
        });
        </script>";
    } else {
        // 4. Jika tidak ada riwayat, Lanjut proses hapus
        $query_hapus = mysqli_query($conn, "DELETE FROM barang WHERE id = '$id_barang'");
       
        if ($query_hapus) {
            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Data Barang berhasil dihapus secara permanen.',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#198754'
                }).then(() => {
                    window.location.href = 'kelola.php';
                });
            });
            </script>";
        } else {
            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire('Gagal!', 'Terjadi kesalahan sistem saat menghapus data.', 'error');
            });
            </script>";
        }
    }
}

// ==========================================
// 2. LOGIKA FILTER & PAGINATION BARANG
// ==========================================
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';
$kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($conn, $_GET['kategori']) : '';
$kondisi = isset($_GET['kondisi']) ? mysqli_real_escape_string($conn, $_GET['kondisi']) : '';

// Konfigurasi Pagination
$jumlah_data_per_halaman = 10;
$halaman_aktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
$awal_data = ($jumlah_data_per_halaman * $halaman_aktif) - $jumlah_data_per_halaman;

// Membangun Kondisi Query pencarian dinamis
$kondisi_query = " WHERE 1=1";

if ($cari != '') {
    $kondisi_query .= " AND (nama_barang LIKE '%$cari%' OR kode_barang LIKE '%$cari%')";
}
if ($kategori != '') {
    $kondisi_query .= " AND kategori = '$kategori'";
}
if ($kondisi != '') {
    $kondisi_query .= " AND kondisi = '$kondisi'";
}

// Menghitung Total Data (Penting untuk Pagination)
$query_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang" . $kondisi_query);
$total_data = mysqli_fetch_assoc($query_count)['total'];
$total_halaman = ceil($total_data / $jumlah_data_per_halaman);

// Query Utama Ditambah LIMIT untuk membatasi 10 data sekaligus memuat subquery riwayat stok masuk & keluar
$query = "SELECT *,
          (SELECT COALESCE(SUM(jumlah_masuk), 0) FROM barang_masuk WHERE id_barang = barang.id) AS total_masuk,
          (SELECT COALESCE(SUM(jumlah_keluar), 0) FROM barang_keluar WHERE id_barang = barang.id) AS total_keluar
          FROM barang" . $kondisi_query . " ORDER BY id DESC LIMIT $awal_data, $jumlah_data_per_halaman";
$result = mysqli_query($conn, $query);

// Mengambil daftar kategori dari tabel kategori untuk opsi dropdown filter
$query_kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Menyimpan Parameter Pencarian ke URL untuk Pagination
$url_query = "";
if($cari != '') $url_query .= "&cari=".urlencode($cari);
if($kategori != '') $url_query .= "&kategori=".urlencode($kategori);
if($kondisi != '') $url_query .= "&kondisi=".urlencode($kondisi);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Inventaris - Daftar Barang</title>
   
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
   
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7fe; color: #2b3674; }
       
        /* Sidebar Hijau */
        .sidebar { background: #198754; width: 280px; height: 100vh; position: fixed; top: 0; left: 0; box-shadow: 5px 0 20px rgba(0,0,0,0.03); padding: 30px 20px; z-index: 100;}
        .sidebar-brand { display: flex; align-items: center; gap: 12px; font-weight: 700; font-size: 24px; color: #ffffff; margin-bottom: 40px; padding-left: 10px;}
        .brand-icon { background: #ffffff; color: #198754; padding: 5px 10px; border-radius: 10px; font-size: 20px;}
        .sidebar .text-muted { color: #a3cfbb !important; }
        .nav-link { color: #d1e7dd; font-weight: 500; padding: 14px 20px; border-radius: 12px; margin-bottom: 8px; transition: all 0.3s ease; display: flex; align-items: center; gap: 15px; font-size: 15px; text-decoration: none;}
        .nav-link i { font-size: 18px; }
        .nav-link:hover { background-color: rgba(255, 255, 255, 0.1); color: #ffffff; transform: translateX(5px); }
        .nav-link.active { background: #ffffff; color: #198754; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        .nav-link.text-danger { color: #ffcccc !important; }
        .nav-link.text-danger:hover { background-color: #dc3545; color: #ffffff !important; }

        .main-content { margin-left: 280px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover;}
       
        .content-card { background: #ffffff; border-radius: 20px; padding: 25px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
       
        /* Filter Styles */
        .filter-container { background: #ffffff; border-radius: 20px; padding: 20px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .form-select, .form-control { border-radius: 12px; padding: 10px 15px; border: 1px solid #e9ecef; font-size: 14px;}
        .form-select:focus, .form-control:focus { border-color: #198754; box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.15); }
       
        .table { color: #2b3674; margin-top: 10px; }
        .table thead th { border-bottom: 2px solid #f4f7fe; color: #a3aed1; font-weight: 600; font-size: 14px; padding: 15px; }
        .table tbody td { border-bottom: 1px solid #f4f7fe; padding: 15px; vertical-align: middle; font-size: 14px; }
        .badge-kondisi { padding: 8px 12px; border-radius: 8px; font-weight: 500; font-size: 12px; }

        /* Pagination Styles */
        .page-link { color: #198754; border: none; font-weight: 500; padding: 8px 16px; border-radius: 8px; margin: 0 3px;}
        .page-item.active .page-link { background-color: #198754; color: white; box-shadow: 0 4px 10px rgba(25,135,84,0.2); }
        .page-item.disabled .page-link { color: #a3aed1; background-color: transparent;}
        .page-link:hover:not(.disabled) { background-color: #e9f3ec; color: #198754; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand"><span class="brand-icon"><i class="bi bi-box-seam"></i></span>E-Inventaris</div>
        <nav class="nav flex-column">
            <p class="text-muted small fw-bold px-3 mb-2">MENU UTAMA</p>
            <a class="nav-link" href="dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a class="nav-link" href="kategori.php"><i class="bi bi-tags-fill"></i> Kategori Barang</a>
            <a class="nav-link active" href="kelola.php"><i class="bi bi-folder2-open"></i> Daftar Barang</a>
            <a class="nav-link" href="barang_masuk.php"><i class="bi bi-box-arrow-in-down-right"></i> Barang Masuk</a>
            <a class="nav-link" href="barang_keluar.php"><i class="bi bi-box-arrow-up-right"></i> Barang Keluar</a>
           
            <p class="text-muted small fw-bold px-3 mt-4 mb-2">PENGATURAN</p>
            <a class="nav-link" href="cetak.php"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a>
            <a class="nav-link text-danger mt-3" href="logout.php" onclick="konfirmasiKeluar(event)"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="topbar">
            <div>
                <h3 class="fw-bold mb-0">Daftar Barang</h3>
                <p class="text-muted small mb-0">Manajemen stok dan aset inventaris</p>
            </div>
           
            <div class="d-flex align-items-center gap-4">
                <div class="user-profile">
                    <i class="bi bi-bell fs-5 text-muted" style="cursor: pointer;"></i>
                    <img src="https://ui-avatars.com/api/?name=Admin+School&background=0d6efd&color=fff" alt="Profile">
                </div>
            </div>
        </div>
       
        <div class="filter-container">
            <form action="kelola.php" method="GET" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0" style="border-radius: 12px 0 0 12px;">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" name="cari" class="form-control border-start-0" placeholder="Cari nama atau kode barang..." value="<?= htmlspecialchars($cari); ?>" style="border-radius: 0 12px 12px 0;">
                    </div>
                </div>
               
                <div class="col-md-3">
                    <select name="kategori" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua Kategori --</option>
                        <?php
                        mysqli_data_seek($query_kategori, 0);
                        while($row_kat = mysqli_fetch_assoc($query_kategori)) :
                        ?>
                            <option value="<?= htmlspecialchars($row_kat['nama_kategori']); ?>" <?= ($kategori == $row_kat['nama_kategori']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($row_kat['nama_kategori']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
               
                <div class="col-md-3">
                    <select name="kondisi" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua Kondisi --</option>
                        <option value="Baik" <?= ($kondisi == 'Baik') ? 'selected' : ''; ?>>Baik</option>
                        <option value="Rusak" <?= ($kondisi == 'Rusak') ? 'selected' : ''; ?>>Rusak</option>
                    </select>
                </div>
               
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 mb-2" style="border-radius: 12px; font-weight: 500;">Filter</button>
                </div>
            </form>
        </div>

        <?php if($cari != '' || $kategori != '' || $kondisi != '') : ?>
            <div class="alert alert-info py-2 d-flex justify-content-between align-items-center mb-4 border-0 shadow-sm" style="border-radius: 12px; background-color: #e0f2fe; color: #0284c7;">
                <span>Menampilkan hasil pencarian berdasarkan filter yang dipilih.</span>
                <a href="kelola.php" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;">Reset Semua</a>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">Tabel Data Barang</h5>
                <div class="d-flex gap-2">
                    <a href="tambah.php" class="btn btn-success rounded-pill px-4 shadow-sm" style="background-color: #198754; border: none;">
                        <i class="bi bi-plus-lg me-2"></i>Tambah Barang
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok Awal</th>
                            <th>Stok Saat Ini</th>
                            <th>Kondisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if(mysqli_num_rows($result) > 0) :
                            $i = $awal_data + 1;
                            while($row = mysqli_fetch_assoc($result)) :
                                $stok_awal = isset($row['stok_awal']) ? $row['stok_awal'] : ($row['jumlah'] - $row['total_masuk'] + $row['total_keluar']);
                        ?>
                        <tr>
                            <td><?= $i++; ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['kode_barang']); ?></span></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['nama_barang']); ?></td>
                            <td><?= htmlspecialchars($row['kategori']); ?></td>
                            <td><span class="fw-semibold text-secondary"><?= $stok_awal; ?></span></td>
                            <td><span class="fw-bold text-dark"><?= $row['jumlah']; ?></span></td>
                            <td>
                                <?php if(strpos(strtolower($row['kondisi']), 'baik') !== false) : ?>
                                    <span class="badge-kondisi bg-success bg-opacity-10 text-success">Tersedia / Baik</span>
                                <?php else: ?>
                                    <span class="badge-kondisi bg-danger bg-opacity-10 text-danger"><?= htmlspecialchars($row['kondisi']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="edit.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-primary rounded-circle" title="Edit Data"><i class="bi bi-pencil"></i></a>
                                <a href="kelola.php?hapus_barang=<?= $row['id']; ?>" class="btn btn-sm btn-outline-danger rounded-circle ms-1" title="Hapus Data" onclick="konfirmasiHapus(event, this.href)"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Data barang tidak ditemukan.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_data > 0) : ?>
            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <div class="text-muted small">
                    Menampilkan <span class="fw-bold"><?= $awal_data + 1; ?></span>
                    sampai <span class="fw-bold"><?= min($awal_data + $jumlah_data_per_halaman, $total_data); ?></span>
                    dari <span class="fw-bold"><?= $total_data; ?></span> Total Data
                </div>
               
                <?php if ($total_halaman > 1) : ?>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($halaman_aktif <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?halaman=<?= $halaman_aktif - 1; ?><?= $url_query; ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>

                            <?php for ($i = 1; $i <= $total_halaman; $i++) : ?>
                                <li class="page-item <?= ($i == $halaman_aktif) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?halaman=<?= $i; ?><?= $url_query; ?>"><?= $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?= ($halaman_aktif >= $total_halaman) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?halaman=<?= $halaman_aktif + 1; ?><?= $url_query; ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Konfirmasi Keluar/Logout
    function konfirmasiKeluar(event) {
        event.preventDefault();
        Swal.fire({
            title: 'Apakah anda ingin keluar?',
            text: "Sesi anda akan diakhiri!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Keluar!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'logout.php';
            }
        });
    }

    // Konfirmasi Hapus Data Barang di Tabel Utama
    function konfirmasiHapus(event, url) {
        event.preventDefault();
        Swal.fire({
            title: 'Hapus Barang?',
            text: "Data barang ini akan dihapus permanen jika tidak ada riwayat transaksi!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    }
    </script>
</body>
</html>
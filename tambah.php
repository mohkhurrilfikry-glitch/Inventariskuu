<?php
session_start();
require 'koneksi.php'; 

// Logika untuk menyimpan data
if (isset($_POST["submit"])) {
    $kode = mysqli_real_escape_string($conn, $_POST["kode_barang"]);
    $nama = mysqli_real_escape_string($conn, $_POST["nama_barang"]);
    $kategori = mysqli_real_escape_string($conn, $_POST["kategori"]);
    $kondisi = mysqli_real_escape_string($conn, $_POST["kondisi"]);
    $jumlah = mysqli_real_escape_string($conn, $_POST["jumlah"]);

    // Penanganan auto increment manual
    $cek_id = mysqli_query($conn, "SELECT MAX(id) AS id_terbesar FROM barang");
    $data_id = mysqli_fetch_assoc($cek_id);
    $id_baru = (empty($data_id['id_terbesar'])) ? 1 : $data_id['id_terbesar'] + 1;

    $query = "INSERT INTO barang (id, kode_barang, nama_barang, kategori, kondisi, jumlah) 
              VALUES ('$id_baru', '$kode', '$nama', '$kategori', '$kondisi', '$jumlah')";
    
    $eksekusi = mysqli_query($conn, $query);
    if($eksekusi) {
        // Notifikasi Sukses menggunakan SweetAlert2
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Data barang berhasil disimpan!',
                confirmButtonColor: '#0d6efd',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'kelola.php';
                }
            });
        });
        </script>";
    } else {
        // Notifikasi Gagal menggunakan SweetAlert2
        $error = mysqli_error($conn);
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: 'Gagal menyimpan data: $error',
                confirmButtonColor: '#2b3674',
                confirmButtonText: 'OK'
            });
        });
        </script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Inventaris - Tambah Barang</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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

        /* MAIN CONTENT STYLES */
        .main-content { margin-left: 280px; padding: 30px 40px; }
        
        /* TOPBAR / HEADER */
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .search-box { background: #ffffff; border-radius: 20px; padding: 10px 20px; display: flex; align-items: center; width: 300px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .search-box input { border: none; outline: none; background: transparent; width: 100%; margin-left: 10px; font-size: 14px;}
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover;}

        /* CARD UNTUK FORM */
        .content-card { background: #ffffff; border-radius: 20px; padding: 30px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }

        /* KUSTOMISASI INPUT FORM */
        .form-control, .form-select { border-radius: 10px; padding: 12px 15px; border: 1px solid #e2e8f0; font-size: 14px; }
        .form-control:focus, .form-select:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.1); }
        .form-label { font-weight: 500; color: #475569; margin-bottom: 8px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand">
            <span class="brand-icon"><i class="bi bi-box-seam"></i></span>
            E-Inventaris
        </div>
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
                <h3 class="fw-bold mb-0">Tambah Barang</h3>
                <p class="text-muted small mb-0">Masukkan data inventaris baru ke sistem</p>
            </div>
            <div class="d-flex align-items-center gap-4">
                <form action="kelola.php" method="GET" class="search-box m-0" style="display: flex; align-items: center;">
                    <button type="submit" style="background: transparent; border: none; padding: 0;">
                        <i class="bi bi-search text-muted"></i>
                    </button>
                    <input type="text" name="cari" placeholder="Cari data barang..." style="border: none; outline: none; background: transparent; width: 100%; margin-left: 10px; font-size: 14px;" required>
                </form>
                <div class="user-profile">
                    <i class="bi bi-bell fs-5 text-muted"></i>
                    <img src="https://ui-avatars.com/api/?name=Admin+School&background=0d6efd&color=fff" alt="Profile">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="content-card">
                    <h5 class="fw-bold mb-4 border-bottom pb-3"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Form Tambah Data</h5>
                    
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label">Kode Barang</label>
                            <input type="text" class="form-control" name="kode_barang" placeholder="Contoh: ELK-001" required autocomplete="off">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Barang</label>
                            <input type="text" class="form-control" name="nama_barang" placeholder="Contoh: Proyektor Epson" required autocomplete="off">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="kategori" required>
                                    <option value="" disabled selected>-- Pilih Kategori --</option>
                                    <?php
                                    // MENGAMBIL DATA KATEGORI SECARA DINAMIS DARI DATABASE
                                    $query_kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
                                    while ($data_kat = mysqli_fetch_array($query_kategori)) {
                                        // Catatan: Value diset menggunakan nama_kategori untuk menyamakan dengan struktur tabel barang sebelumnya.
                                        // Jika relasi tabelmu menggunakan ID, ganti value menjadi $data_kat['id_kategori']
                                        echo "<option value='" . $data_kat['nama_kategori'] . "'>" . $data_kat['nama_kategori'] . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kondisi</label>
                                <select class="form-select" name="kondisi" required>
                                    <option value="" disabled selected>-- Pilih Kondisi --</option>
                                    <option value="Baik">Baik</option>
                                    <option value="Rusak">Rusak</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Jumlah</label>
                            <input type="number" class="form-control" name="jumlah" min="1" placeholder="0" required>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="submit" class="btn btn-primary px-4 py-2" style="border-radius: 10px; font-weight: 500;">
                                <i class="bi bi-save me-2"></i>Simpan
                            </button>
                            <a href="kelola.php" class="btn btn-light px-4 py-2" style="border-radius: 10px; font-weight: 500; border: 1px solid #e2e8f0; color: #475569;">
                                Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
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
    </script>
</body>
</html>
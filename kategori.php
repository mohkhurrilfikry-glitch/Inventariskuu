<?php
session_start();
require 'koneksi.php';

// 1. Konfigurasi Pagination Kategori
$jumlah_data_per_halaman = 10;
$halaman_aktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
$awal_data = ($jumlah_data_per_halaman * $halaman_aktif) - $jumlah_data_per_halaman;

// Hitung total kategori
$query_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM kategori");
$total_data = mysqli_fetch_assoc($query_count)['total'];
$total_halaman = ceil($total_data / $jumlah_data_per_halaman);

// Query ambil data kategori
$query_tabel = "SELECT * FROM kategori ORDER BY nama_kategori ASC LIMIT $awal_data, $jumlah_data_per_halaman";
$kategori_data = mysqli_query($conn, $query_tabel);

// 2. Proses Tambah Kategori
if (isset($_POST['simpan_kategori'])) {
    $nama_kategori = mysqli_real_escape_string($conn, htmlspecialchars($_POST['nama_kategori']));
    
    // Cek apakah kategori sudah ada
    $cek = mysqli_query($conn, "SELECT * FROM kategori WHERE nama_kategori = '$nama_kategori'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire('Gagal!', 'Nama kategori sudah terdaftar!', 'error');
        });
        </script>";
    } else {
        $insert = mysqli_query($conn, "INSERT INTO kategori (nama_kategori) VALUES ('$nama_kategori')");
        if ($insert) {
            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Kategori baru berhasil ditambahkan!',
                    icon: 'success',
                    confirmButtonColor: '#198754'
                }).then(() => { window.location.href = 'kategori.php'; });
            });
            </script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Inventaris - Kategori Barang</title>
    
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
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .content-card { background: #ffffff; border-radius: 20px; padding: 25px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .table thead th { border-bottom: 2px solid #f4f7fe; color: #a3aed1; font-weight: 600; font-size: 14px; padding: 15px; }
        .table tbody td { border-bottom: 1px solid #f4f7fe; padding: 15px; vertical-align: middle; font-size: 14px; }
        
        /* Pagination Styles */
        .page-link { color: #198754; border: none; font-weight: 500; padding: 8px 16px; border-radius: 8px; margin: 0 3px;}
        .page-item.active .page-link { background-color: #198754; color: white; box-shadow: 0 4px 10px rgba(25,135,84,0.2); }
        .page-item.disabled .page-link { color: #a3aed1; background-color: transparent;}
        .page-link:hover:not(.disabled) { background-color: #e9f3ec; color: #198754; }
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
            <a class="nav-link active" href="kategori.php"><i class="bi bi-tags-fill"></i> Kategori Barang</a>
            <a class="nav-link" href="kelola.php"><i class="bi bi-folder2-open"></i> Daftar Barang</a>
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
                <h3 class="fw-bold mb-0">Kategori Barang</h3>
                <p class="text-muted small mb-0">Pengelompokan jenis aset barang / inventaris</p>
            </div>
            <button class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKategori">
                <i class="bi bi-plus-circle me-2"></i>Tambah Kategori
            </button>
        </div>

        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="10%">No</th>
                            <th>Nama Kategori Barang</th>
                            <th width="15%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(mysqli_num_rows($kategori_data) > 0) :
                            $no = $awal_data + 1;
                            while($row = mysqli_fetch_assoc($kategori_data)) :
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['nama_kategori']); ?></td>
                            <td class="text-center">
                                <a href="hapus_kategori.php?id=<?= $row['id_kategori']; ?>" onclick="konfirmasiHapus(event, this.href)" class="btn btn-sm btn-outline-danger rounded-circle shadow-sm">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                        <tr>
                            <td colspan="3" class="text-center py-5 text-muted">Belum ada data kategori.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_data > 0 && $total_halaman > 1) : ?>
            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <div class="text-muted small">
                    Menampilkan <span class="fw-bold"><?= $awal_data + 1; ?></span> 
                    sampai <span class="fw-bold"><?= min($awal_data + $jumlah_data_per_halaman, $total_data); ?></span> 
                    dari <span class="fw-bold"><?= $total_data; ?></span> Kategori
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($halaman_aktif <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?halaman=<?= $halaman_aktif - 1; ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $total_halaman; $i++) : ?>
                            <li class="page-item <?= ($i == $halaman_aktif) ? 'active' : ''; ?>">
                                <a class="page-link" href="?halaman=<?= $i; ?>"><?= $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= ($halaman_aktif >= $total_halaman) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?halaman=<?= $halaman_aktif + 1; ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="modalKategori" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 20px; border: none;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold px-2 pt-2">Tambah Kategori Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body px-4 py-3">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Nama Kategori</label>
                            <input type="text" name="nama_kategori" class="form-control rounded-3" placeholder="Contoh: Elektronik, Mebel, dll" required autocomplete="off">
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_kategori" class="btn btn-success rounded-pill px-4">Simpan Kategori</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function konfirmasiHapus(event, url) {
        event.preventDefault();
        Swal.fire({
            title: 'Hapus Kategori?',
            text: "Kategori yang dihapus tidak bisa dikembalikan!",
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

<?php if (isset($_SESSION['notif_hapus'])) : ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: '<?= $_SESSION['notif_hapus'] == 'sukses' ? 'Berhasil!' : 'Gagal!' ?>',
            text: '<?= $_SESSION['notif_hapus'] == 'sukses' ? 'Kategori berhasil dihapus dari sistem.' : 'Gagal menghapus kategori. Pastikan data tidak digunakan.' ?>',
            icon: '<?= $_SESSION['notif_hapus'] == 'sukses' ? 'success' : 'error' ?>',
            confirmButtonColor: '#198754'
        });
    });
    </script>
    <?php unset($_SESSION['notif_hapus']); ?>
<?php endif; ?>

</body>
</html>
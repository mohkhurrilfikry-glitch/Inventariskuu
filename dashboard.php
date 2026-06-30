<?php
session_start();

// JIKA BELUM LOGIN, TENDANG KEMBALI KE INDEX (HALAMAN LOGIN TANPA .PHP)
if (!isset($_SESSION["login"])) {
    header("Location: index"); 
    exit;
}

require 'koneksi.php'; 

// ==========================================
// LOGIKA UNTUK FITUR EDIT PROFIL ADMIN
// ==========================================
// Mengambil data user/admin dari tabel (mengambil data pertama)
$query_admin = mysqli_query($conn, "SELECT * FROM user LIMIT 1");
$data_admin = mysqli_fetch_assoc($query_admin);

$admin_id = $data_admin ? $data_admin['id'] : 1;
$admin_username = $data_admin ? $data_admin['username'] : 'Admin';

// Memproses jika tombol Simpan Profil ditekan
if (isset($_POST['simpan_profil'])) {
    $id_admin_edit = $_POST['id_admin'];
    $username_baru = mysqli_real_escape_string($conn, $_POST['username_admin']);
    $password_baru = $_POST['password_baru'];

    if (!empty($password_baru)) {
        // Jika kolom password diisi, update username sekaligus password
        $password_baru = mysqli_real_escape_string($conn, $password_baru);
        $query_update_profil = "UPDATE user SET username = '$username_baru', password = '$password_baru' WHERE id = '$id_admin_edit'";
    } else {
        // Jika kolom password dibiarkan kosong, update username saja
        $query_update_profil = "UPDATE user SET username = '$username_baru' WHERE id = '$id_admin_edit'";
    }

    if (mysqli_query($conn, $query_update_profil)) {
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire('Berhasil!', 'Profil berhasil diperbarui.', 'success').then(() => {
                window.location.href = 'dashboard'; // Refresh halaman ke dashboard tanpa .php
            });
        });
        </script>";
    } else {
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire('Gagal!', 'Terjadi kesalahan sistem.', 'error');
        });
        </script>";
    }
}

// ==========================================
// LOGIKA AMBIL DATA DASHBOARD (STATISTIK KOTAK)
// ==========================================
$res_total = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM barang");
$total_stok = mysqli_fetch_assoc($res_total)['total'] ?? 0;

$res_masuk = mysqli_query($conn, "SELECT SUM(jumlah_masuk) as total_masuk FROM barang_masuk");
$total_masuk = mysqli_fetch_assoc($res_masuk)['total_masuk'] ?? 0;

$res_keluar = mysqli_query($conn, "SELECT SUM(jumlah_keluar) as total_keluar FROM barang_keluar");
$total_keluar = mysqli_fetch_assoc($res_keluar)['total_keluar'] ?? 0;

$res_kategori = mysqli_query($conn, "SELECT COUNT(DISTINCT kategori) as total_kat FROM barang");
$total_kategori = mysqli_fetch_assoc($res_kategori)['total_kat'] ?? 0;


// ==========================================
// LOGIKA AMBIL DATA BULANAN UNTUK GRAFIK
// ==========================================
$tahun_ini = date('Y');

$masuk_bulanan = array_fill(1, 12, 0);
$keluar_bulanan = array_fill(1, 12, 0);

$q_chart_masuk = mysqli_query($conn, "SELECT MONTH(tgl_masuk) as bulan, SUM(jumlah_masuk) as total FROM barang_masuk WHERE YEAR(tgl_masuk) = '$tahun_ini' GROUP BY MONTH(tgl_masuk)");
while ($row = mysqli_fetch_assoc($q_chart_masuk)) {
    $masuk_bulanan[(int)$row['bulan']] = (int)$row['total'];
}

$q_chart_keluar = mysqli_query($conn, "SELECT MONTH(tgl_keluar) as bulan, SUM(jumlah_keluar) as total FROM barang_keluar WHERE YEAR(tgl_keluar) = '$tahun_ini' GROUP BY MONTH(tgl_keluar)");
while ($row = mysqli_fetch_assoc($q_chart_keluar)) {
    $keluar_bulanan[(int)$row['bulan']] = (int)$row['total'];
}

$js_masuk = implode(',', $masuk_bulanan);
$js_keluar = implode(',', $keluar_bulanan);

// ==========================================
// LOGIKA AMBIL DATA AKTIVITAS TERAKHIR
// ==========================================
$query_aktivitas = "
    SELECT 'masuk' as tipe, bm.tgl_masuk as tanggal, bm.jumlah_masuk as jumlah, b.nama_barang 
    FROM barang_masuk bm 
    JOIN barang b ON bm.id_barang = b.id
    UNION ALL
    SELECT 'keluar' as tipe, bk.tgl_keluar as tanggal, bk.jumlah_keluar as jumlah, b.nama_barang 
    FROM barang_keluar bk 
    JOIN barang b ON bk.id_barang = b.id
    ORDER BY tanggal DESC 
    LIMIT 5
";
$result_aktivitas = mysqli_query($conn, $query_aktivitas);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Inventaris - Dashboard</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        .search-box { background: #ffffff; border-radius: 20px; padding: 10px 20px; display: flex; align-items: center; width: 300px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);}
        .search-box input { border: none; outline: none; background: transparent; width: 100%; margin-left: 10px; font-size: 14px;}
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .user-profile img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover;}
        
        .stat-card { border-radius: 20px; padding: 25px; color: white; position: relative; overflow: hidden; border: none; box-shadow: 0 10px 20px rgba(0,0,0,0.05); height: 100%;}
        .stat-card h6 { font-size: 14px; font-weight: 500; opacity: 0.9; margin-bottom: 10px; }
        .stat-card h2 { font-size: 36px; font-weight: 700; margin: 0; }
        .card-icon { position: absolute; right: 20px; bottom: 20px; font-size: 40px; opacity: 0.3;}
        .bg-blue-gradient { background: #1e40af; } 
        .bg-green-gradient { background: #10b981; } 
        .bg-red-gradient { background: #ef4444; } 
        .bg-purple-gradient { background: #8b5cf6; } 
        .content-card { background: #ffffff; border-radius: 20px; padding: 25px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.02);}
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
            <a class="nav-link active" href="dashboard"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a class="nav-link" href="kategori"><i class="bi bi-tags-fill"></i> Kategori Barang</a>
            <a class="nav-link" href="kelola"><i class="bi bi-folder2-open"></i> Daftar Barang</a>
            <a class="nav-link" href="barang_masuk"><i class="bi bi-box-arrow-in-down-right"></i> Barang Masuk</a>
            <a class="nav-link" href="barang_keluar"><i class="bi bi-box-arrow-up-right"></i> Barang Keluar</a>
            
            <p class="text-muted small fw-bold px-3 mt-4 mb-2">PENGATURAN</p>
            <a class="nav-link" href="cetak"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a>
            <a class="nav-link text-danger mt-3" href="logout.php" onclick="konfirmasiKeluar(event)"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </nav>
    </div>

    <div class="main-content">
        
        <div class="topbar">
            <div>
                <h3 class="fw-bold mb-0">Dashboard</h3>
                <p class="text-muted small mb-0">Ringkasan aset dan inventaris sekolah</p>
            </div>
            <div class="d-flex align-items-center gap-4">
                <form action="kelola" method="GET" class="search-box m-0" style="display: flex; align-items: center;">
                    <button type="submit" style="background: transparent; border: none; padding: 0;">
                        <i class="bi bi-search text-muted"></i>
                    </button>
                    <input type="text" name="cari" placeholder="Cari data barang..." style="border: none; outline: none; background: transparent; width: 100%; margin-left: 10px; font-size: 14px;" required>
                </form>

                <div class="user-profile dropdown">
                    <i class="bi bi-bell fs-5 text-muted me-3" style="cursor: pointer;"></i>
                    <a href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="text-decoration: none;">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($admin_username); ?>&background=0d6efd&color=fff" alt="Profile" class="rounded-circle shadow-sm" width="40" height="40" style="object-fit: cover;">
                    </a>
                    
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0" style="border-radius: 12px; margin-top: 10px; min-width: 200px;">
                        <li class="text-center py-2">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($admin_username); ?>&background=0d6efd&color=fff" alt="Profile" class="rounded-circle mb-2" width="50" height="50">
                            <h6 class="dropdown-header fw-bold text-dark p-0 fs-6">Halo, <?= htmlspecialchars($admin_username); ?>!</h6>
                            <small class="text-muted">Administrator</small>
                        </li>
                        <li><hr class="dropdown-divider my-2"></li>
                        <li><a class="dropdown-item py-2 fw-medium" href="#" data-bs-toggle="modal" data-bs-target="#modalProfil"><i class="bi bi-person-circle me-2 text-primary fs-5"></i> Edit Profil</a></li>
                        <li><a class="dropdown-item py-2 fw-medium text-danger" href="logout.php" onclick="konfirmasiKeluar(event)"><i class="bi bi-box-arrow-right me-2 fs-5"></i> Keluar</a></li>
                    </ul>
                </div>

            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card bg-blue-gradient">
                    <h6>Total Barang</h6>
                    <h2><?= $total_stok; ?></h2>
                    <i class="bi bi-boxes card-icon"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-green-gradient">
                    <h6>Barang Masuk</h6>
                    <h2><?= $total_masuk; ?></h2>
                    <i class="bi bi-arrow-up-circle card-icon"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-red-gradient">
                    <h6>Barang Keluar</h6>
                    <h2><?= $total_keluar; ?></h2>
                    <i class="bi bi-arrow-down-circle card-icon"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-purple-gradient">
                    <h6>Kategori</h6>
                    <h2><?= $total_kategori; ?></h2>
                    <i class="bi bi-tags card-icon"></i>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-8">
                <div class="content-card h-100">
                    <h5 class="fw-bold mb-4">Data Barang Masuk & Keluar (<?= $tahun_ini; ?>)</h5>
                    <div style="position: relative; height: 260px; width: 100%;">
                        <canvas id="grafikInventaris"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="content-card h-100">
                    <h5 class="fw-bold mb-4">Aktivitas Terakhir</h5>
                    
                    <?php if($result_aktivitas && mysqli_num_rows($result_aktivitas) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result_aktivitas)): ?>
                            <?php 
                                $tgl_format = date('d M Y', strtotime($row['tanggal']));
                                
                                // Penyesuaian warna & ikon berdasarkan tipe aktivitas
                                if($row['tipe'] == 'masuk') {
                                    $label = "Barang Masuk";
                                    $icon = "bi-box-arrow-in-down-right";
                                    $bg_color = "bg-success";
                                    $text_color = "text-success";
                                    $qty_sign = "+";
                                } else {
                                    $label = "Barang Keluar";
                                    $icon = "bi-box-arrow-up-right";
                                    $bg_color = "bg-danger";
                                    $text_color = "text-danger";
                                    $qty_sign = "-";
                                }
                            ?>
                            <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                <div class="<?= $bg_color ?> text-white rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                    <i class="bi <?= $icon ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <p class="mb-0 fw-bold fs-6 text-truncate" style="max-width: 150px;"><?= htmlspecialchars($row['nama_barang']); ?></p>
                                    <small class="text-muted"><?= $label ?> &bull; <?= $tgl_format ?></small>
                                </div>
                                <div class="fw-bold <?= $text_color ?>">
                                    <?= $qty_sign . $row['jumlah'] ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-black-50"></i>
                            <small>Belum ada aktivitas barang masuk atau keluar.</small>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="modalProfil" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 20px; border: none;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold px-2 pt-2">Edit Profil Sistem</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body px-4 py-4">
                        <input type="hidden" name="id_admin" value="<?= $admin_id; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Username</label>
                            <input type="text" name="username_admin" class="form-control rounded-3" value="<?= htmlspecialchars($admin_username); ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-muted small fw-bold">Password Baru (Opsional)</label>
                            <div class="input-group">
                                <input type="password" name="password_baru" id="passwordBaruProfil" class="form-control rounded-3 border-end-0" placeholder="Biarkan kosong jika tidak diganti">
                                <span class="input-group-text bg-white rounded-3 border-start-0" style="cursor:pointer;" onclick="togglePasswordProfil()">
                                    <i class="bi bi-eye-slash text-muted" id="ikonMataProfil"></i>
                                </span>
                            </div>
                            <small class="text-muted d-block mt-2" style="font-size: 11px;">*Hanya isi kolom password jika ingin mengubah kata sandi lama.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_profil" class="btn btn-primary rounded-pill px-4">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    const ctx = document.getElementById('grafikInventaris').getContext('2d');
    const grafikInventaris = new Chart(ctx, {
        type: 'bar', 
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [
                {
                    label: 'Barang Masuk',
                    data: [<?= $js_masuk; ?>],
                    backgroundColor: '#10b981', 
                    borderRadius: 6,
                    borderSkipped: false,
                },
                {
                    label: 'Barang Keluar',
                    data: [<?= $js_keluar; ?>],
                    backgroundColor: '#ef4444', 
                    borderRadius: 6,
                    borderSkipped: false,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: { family: 'Poppins', size: 12 },
                        boxWidth: 15
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { family: 'Poppins', size: 11 } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0, 0, 0, 0.04)' },
                    ticks: { font: { family: 'Poppins', size: 11 } }
                }
            }
        }
    });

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
                // Diarahkan langsung ke file logout.php agar tidak terjadi error 404
                window.location.href = 'logout.php'; 
            }
        })
    }

    // FITUR MATA (LIHAT PASSWORD DI MODAL PROFIL)
    function togglePasswordProfil() {
        const inputPass = document.getElementById('passwordBaruProfil');
        const ikonMata = document.getElementById('ikonMataProfil');
        if (inputPass.type === 'password') {
            inputPass.type = 'text';
            ikonMata.classList.replace('bi-eye-slash', 'bi-eye');
        } else {
            inputPass.type = 'password';
            ikonMata.classList.replace('bi-eye', 'bi-eye-slash');
        }
    }
    </script>
</body>
</html>
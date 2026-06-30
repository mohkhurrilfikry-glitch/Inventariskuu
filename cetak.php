<?php
session_start();
require 'koneksi.php'; // Pastikan koneksi ke database db_inventori sudah benar

// 1. Inisialisasi Variabel Filter
$tgl_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : '';
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : '';

$filter_masuk = "";
$filter_keluar = "";
$having_clause = ""; // Variabel baru untuk memfilter baris yang kosong
$teks_periode = "Semua Data";

// 2. Cek apakah filter tanggal diisi
if (!empty($tgl_mulai) && !empty($tgl_selesai)) {
    // Tambahkan alias 'bm.' dan 'bk.' pada kolom tanggal agar tidak ambiguous
    $filter_masuk = " AND bm.tgl_masuk BETWEEN '$tgl_mulai' AND '$tgl_selesai'";
    $filter_keluar = " AND bk.tgl_keluar BETWEEN '$tgl_mulai' AND '$tgl_selesai'";
    
    // Tambahkan HAVING agar hanya menampilkan barang yang ada pergerakan (masuk/keluar) di tanggal tersebut
    $having_clause = " HAVING total_masuk > 0 OR total_keluar > 0";
    
    // Ubah format teks periode untuk ditampilkan di laporan cetak
    $teks_periode = date('d M Y', strtotime($tgl_mulai)) . " s/d " . date('d M Y', strtotime($tgl_selesai));
}

// 3. Query Utama dengan Subquery yang sudah disisipkan variabel filter
$query_sql = "
    SELECT 
        b.id, 
        b.kode_barang, 
        b.nama_barang, 
        b.kategori,
        b.kondisi, 
        b.jumlah AS stok_akhir,
        COALESCE(SUM(bm.jumlah_masuk), 0) AS total_masuk,
        COALESCE(SUM(bk.jumlah_keluar), 0) AS total_keluar,
        MAX(bm.tgl_masuk) AS tanggal_masuk
    FROM barang b
    LEFT JOIN barang_masuk bm ON b.id = bm.id_barang $filter_masuk
    LEFT JOIN barang_keluar bk ON b.id = bk.id_barang $filter_keluar
    GROUP BY b.id
    $having_clause
    ORDER BY b.nama_barang ASC
";

$data_laporan = mysqli_query($conn, $query_sql);

if (!$data_laporan) {
    die("Query Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Inventaris - Laporan</title>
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

        @media print {
            .sidebar { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; width: 100% !important; }
            .no-print { display: none !important; } 
            body { background-color: #ffffff !important; }
            .card { box-shadow: none !important; border: none !important; padding: 0 !important; }
            .card-body { padding: 0 !important; }
            
            .table { font-size: 12px !important; }
            .table th, .table td { padding: 8px !important; }
        }
    </style>
</head>
<body>

    <div class="sidebar d-print-none">
        <div class="sidebar-brand">
            <span class="brand-icon"><i class="bi bi-box-seam"></i></span>
            E-Inventaris
        </div>
        <nav class="nav flex-column">
            <p class="text-muted small fw-bold px-3 mb-2">MENU UTAMA</p>
            <a class="nav-link" href="dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a class="nav-link" href="kategori.php"><i class="bi bi-tags-fill"></i> Kategori Barang</a>
            <a class="nav-link" href="kelola.php"><i class="bi bi-folder2-open"></i> Daftar Barang</a>
            <a class="nav-link" href="barang_masuk.php"><i class="bi bi-box-arrow-in-down-right"></i> Barang Masuk</a>
            <a class="nav-link" href="barang_keluar.php"><i class="bi bi-box-arrow-up-right"></i> Barang Keluar</a>
            
            <p class="text-muted small fw-bold px-3 mt-4 mb-2">PENGATURAN</p>
            <a class="nav-link active" href="cetak.php"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a>
            <a class="nav-link text-danger mt-3" href="logout.php" onclick="konfirmasiKeluar(event)"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </nav>
    </div>

    <div class="main-content">
        
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div>
                <h3 class="fw-bold mb-0" style="color: #2b3674;">Laporan Inventaris</h3>
                <p class="text-muted small mb-0">Filter, Pratinjau, dan cetak data aset</p>
            </div>
            <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 py-2" style="font-weight: 500;">
                <i class="bi bi-printer-fill me-2"></i> Cetak Dokumen
            </button>
        </div>

        <div class="card border-0 mb-4 no-print" style="border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.03);">
            <div class="card-body p-4">
                <form action="" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">Dari Tanggal</label>
                        <input type="date" name="tgl_mulai" class="form-control rounded-3" value="<?= htmlspecialchars($tgl_mulai); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">Sampai Tanggal</label>
                        <input type="date" name="tgl_selesai" class="form-control rounded-3" value="<?= htmlspecialchars($tgl_selesai); ?>" required>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-success rounded-pill px-4 w-100">
                            <i class="bi bi-funnel-fill me-1"></i> Filter
                        </button>
                        <a href="cetak.php" class="btn btn-light border rounded-pill px-4 w-100 text-center">
                            <i class="bi bi-arrow-clockwise me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0" style="border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.03);">
            <div class="card-body p-5">
                
                <div class="text-center mb-4">
                    <h4 class="fw-bold mb-1" style="color: #1e3a8a;">LAPORAN INVENTARIS SEKOLAH</h4>
                    <h6 class="fw-semibold text-dark mb-2">Sistem Informasi Manajemen Aset Digital</h6>
                    <p class="text-muted small mb-0">Jl. Pendidikan No. 123, Surabaya, Jawa Timur | Email: info@sekolah.sch.id</p>
                </div>
                
                <hr style="border: 1px solid #1e3a8a; opacity: 1; margin-bottom: 25px;">
                
                <div class="d-flex justify-content-between mb-3">
                    <p class="fw-bold small mb-0 text-dark">Periode: <span class="text-primary"><?= $teks_periode; ?></span></p>
                    <p class="fw-bold small mb-0 text-dark">Tanggal Cetak: <?php echo date('d F Y'); ?></p>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle">
                        <thead class="table-light text-muted small fw-bold">
                            <tr>
                                <th class="py-3">No</th>
                                <th class="py-3">Kode</th>
                                <th class="py-3">Nama Barang</th>
                                <th class="py-3">Kategori</th>
                                <th class="py-3">Kondisi</th>
                                <th class="py-3">Barang Masuk</th>
                                <th class="py-3">Barang Keluar</th>
                                <th class="py-3">Stok Awal</th> 
                                <th class="py-3">Stok Akhir</th>
                                <th class="py-3">Tanggal Masuk</th>
                            </tr>
                        </thead>
                        <tbody class="text-dark">
                            <?php 
                            $no = 1;
                            if(mysqli_num_rows($data_laporan) > 0) {
                                while($row = mysqli_fetch_assoc($data_laporan)) { 
                                    // Menghitung Stok Awal: Stok Akhir saat ini - Barang Masuk + Barang Keluar
                                    $stok_awal = $row['stok_akhir'] - $row['total_masuk'] + $row['total_keluar'];
                                    
                                    // Format tanggal masuk (jika kosong/belum ada riwayat, tampilkan strip '-')
                                    $tanggal_masuk = !empty($row['tanggal_masuk']) ? date('d-m-Y', strtotime($row['tanggal_masuk'])) : '-';
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['kode_barang'] ?? ''); ?></td>
                                <td class="fw-bold text-start"><?= htmlspecialchars($row['nama_barang'] ?? ''); ?></td>
                                <td><?= htmlspecialchars($row['kategori'] ?? ''); ?></td>
                                <td><?= htmlspecialchars($row['kondisi'] ?? ''); ?></td>
                                <td class="text-success fw-semibold">+<?= $row['total_masuk']; ?></td>
                                <td class="text-danger fw-semibold">-<?= $row['total_keluar']; ?></td>
                                <td class="fw-semibold text-primary"><?= $stok_awal; ?></td> 
                                <td class="fw-bold fs-6"><?= $row['stok_akhir']; ?></td> 
                                <td><?= $tanggal_masuk; ?></td>
                            </tr>
                            <?php 
                                } 
                            } else {
                                echo "<tr><td colspan='10' class='text-muted py-4'>Tidak ada data transaksi di tanggal tersebut</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="row mt-5 pt-4 text-center text-dark">
                    <div class="col-6">
                        <p class="mb-5">Mengetahui,<br>Kepala Sekolah</p>
                        <p class="fw-bold mb-0">( _________________________ )</p>
                    </div>
                    <div class="col-6">
                        <p class="mb-5">Surabaya, <?php echo date('d F Y'); ?><br>Administrator Inventaris</p>
                        <p class="fw-bold mb-0">( _________________________ )</p>
                    </div>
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
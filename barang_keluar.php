<?php
session_start();
require 'koneksi.php';

// 1. Konfigurasi Pagination (Batas Data per Halaman)
$jumlah_data_per_halaman = 10;
$halaman_aktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
$awal_data = ($jumlah_data_per_halaman * $halaman_aktif) - $jumlah_data_per_halaman;

// 2. Menghitung Total Data Riwayat Barang Keluar
$query_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang_keluar JOIN barang ON barang_keluar.id_barang = barang.id");
$total_data = mysqli_fetch_assoc($query_count)['total'];
$total_halaman = ceil($total_data / $jumlah_data_per_halaman);

// 3. Query Utama Ditambah LIMIT untuk membatasi 10 data per halaman (Menambahkan barang.jumlah untuk stok)
$query_tabel = "SELECT barang_keluar.*, barang.nama_barang, barang.kategori, barang.jumlah as stok_sekarang 
                FROM barang_keluar 
                JOIN barang ON barang_keluar.id_barang = barang.id 
                ORDER BY barang_keluar.tgl_keluar DESC
                LIMIT $awal_data, $jumlah_data_per_halaman";
$riwayat = mysqli_query($conn, $query_tabel);

// Ambil daftar semua barang untuk master data JavaScript (Tidak di-limit untuk kebutuhan modal)
$barang_list = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang ASC");

// Ambil daftar kategori dari tabel kategori agar sinkron dengan fitur filter
$kategori_list = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

if (isset($_POST['simpan_keluar'])) {
    $id_barang = $_POST['id_barang'];
    $jumlah = (int)$_POST['jumlah_keluar'];
    $tgl = $_POST['tgl_keluar'];
    $ket = mysqli_real_escape_string($conn, htmlspecialchars($_POST['keterangan']));

    // Cek ketersediaan stok saat ini
    $cek_stok = mysqli_query($conn, "SELECT jumlah FROM barang WHERE id = '$id_barang'");
    $stok_saat_ini = mysqli_fetch_assoc($cek_stok)['jumlah'];

    if ($jumlah > $stok_saat_ini) {
        // Gagal, stok tidak cukup
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire('Gagal!', 'Jumlah barang keluar melebihi stok yang tersedia (Sisa stok: $stok_saat_ini).', 'error');
        });
        </script>";
    } else {
        // Lanjut simpan
        $insert = mysqli_query($conn, "INSERT INTO barang_keluar (id_barang, jumlah_keluar, tgl_keluar, keterangan) VALUES ('$id_barang', '$jumlah', '$tgl', '$ket')");
        $update = mysqli_query($conn, "UPDATE barang SET jumlah = jumlah - $jumlah WHERE id = '$id_barang'");

        if ($insert && $update) {
            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Data Barang Keluar berhasil dicatat!',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#dc3545'
                }).then((result) => {
                    window.location.href = 'barang_keluar.php';
                });
            });
            </script>";
        } else {
            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire('Gagal!', 'Terjadi kesalahan saat menyimpan data.', 'error');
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
    <title>E-Inventaris - Barang Keluar</title>
    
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
        <div class="sidebar-brand"><span class="brand-icon"><i class="bi bi-box-seam"></i></span>E-Inventaris</div>
        <nav class="nav flex-column">
            <p class="text-muted small fw-bold px-3 mb-2">MENU UTAMA</p>
            <a class="nav-link" href="dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a class="nav-link" href="kategori.php"><i class="bi bi-tags-fill"></i> Kategori Barang</a>
            <a class="nav-link" href="kelola.php"><i class="bi bi-folder2-open"></i> Daftar Barang</a>
            <a class="nav-link" href="barang_masuk.php"><i class="bi bi-box-arrow-in-down-right"></i> Barang Masuk</a>
            <a class="nav-link active" href="barang_keluar.php"><i class="bi bi-box-arrow-up-right"></i> Barang Keluar</a>
            
            <p class="text-muted small fw-bold px-3 mt-4 mb-2">PENGATURAN</p>
            <a class="nav-link" href="cetak.php"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a>
            <a class="nav-link text-danger mt-3" href="logout.php" onclick="konfirmasiKeluar(event)"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="topbar">
            <div>
                <h3 class="fw-bold mb-0">Barang Keluar</h3>
                <p class="text-muted small mb-0">Pencatatan pengeluaran atau pemakaian aset</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-danger rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCetak">
                    <i class="bi bi-printer me-2"></i>Cetak Laporan
                </button>
                <button class="btn btn-danger rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-dash-circle me-2"></i>Input Barang Keluar
                </button>
            </div>
        </div>

        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok Awal</th>
                            <th>Stok Saat Ini</th>
                            <th>Tanggal Keluar</th>
                            <th>Jumlah Keluar</th>
                            <th>Keterangan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(mysqli_num_rows($riwayat) > 0) :
                            $no = $awal_data + 1; 
                            while($row = mysqli_fetch_assoc($riwayat)) : 
                                // Kalkulasi stok awal sebelum barang ini dikeluarkan
                                $stok_awal = $row['stok_sekarang'] + $row['jumlah_keluar'];
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($row['nama_barang']); ?></td>
                            <td><?= htmlspecialchars($row['kategori']); ?></td>
                            <td class="text-secondary fw-semibold"><?= $stok_awal; ?></td>
                            <td class="text-success fw-bold"><?= $row['stok_sekarang']; ?></td>
                            <td><?= date('d M Y', strtotime($row['tgl_keluar'])); ?></td>
                            <td><span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill">- <?= $row['jumlah_keluar']; ?></span></td>
                            <td class="text-muted"><?= htmlspecialchars($row['keterangan']); ?></td>
                            <td class="text-center">
                                <a href="hapus_barang_keluar.php?id=<?= $row['id']; ?>" onclick="konfirmasiHapus(event, this.href)" class="btn btn-sm btn-outline-danger rounded-circle shadow-sm" title="Hapus Data">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        else:
                        ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada riwayat data barang keluar.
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
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="modalCetak" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 20px; border: none;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold px-2 pt-2">Filter Tanggal Laporan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="cetak_barang_keluar.php" method="GET" target="_blank">
                    <div class="modal-body px-4 py-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-bold">Tanggal Mulai</label>
                                <input type="date" name="tgl_mulai" class="form-control rounded-3" value="<?= date('Y-m-01'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-bold">Tanggal Selesai</label>
                                <input type="date" name="tgl_selesai" class="form-control rounded-3" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <p class="text-muted small mb-0"><i class="bi bi-info-circle me-1"></i> Laporan akan dibuka pada tab baru dan siap untuk dicetak/disimpan ke PDF.</p>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4"><i class="bi bi-printer me-2"></i>Buka Laporan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 20px; border: none;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold px-2 pt-2">Input Barang Keluar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body px-4 py-4">
                        
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Kategori Barang</label>
                            <select id="kategoriSelect" class="form-select rounded-3" onchange="filterBarang()" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php while($k = mysqli_fetch_assoc($kategori_list)) : ?>
                                    <option value="<?= htmlspecialchars($k['nama_kategori']); ?>"><?= htmlspecialchars($k['nama_kategori']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Pilih Barang</label>
                            <select name="id_barang" id="barangSelect" class="form-select rounded-3" onchange="tampilkanStok()" required disabled>
                                <option value="">-- Pilih Kategori Dahulu --</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small fw-bold">Sisa Stok</label>
                                <input type="text" id="sisaStok" class="form-control rounded-3 bg-light text-center fw-bold text-secondary" readonly placeholder="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small fw-bold">Jumlah Keluar</label>
                                <input type="number" name="jumlah_keluar" id="jumlahKeluar" class="form-control rounded-3 border-danger" min="1" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small fw-bold">Tanggal</label>
                                <input type="date" name="tgl_keluar" class="form-control rounded-3" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-2">
                            <label class="form-label text-muted small fw-bold">Keterangan / Tujuan</label>
                            <textarea name="keterangan" class="form-control rounded-3" rows="2" placeholder="Contoh: Dipinjam Lab Komputer"></textarea>
                        </div>

                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_keluar" class="btn btn-danger rounded-pill px-4">Simpan Data</button>
                    </div>
                </form>

                <select id="masterBarangSelect" style="display: none;">
                    <?php while($b = mysqli_fetch_assoc($barang_list)) : ?>
                        <option value="<?= $b['id']; ?>" data-kategori="<?= htmlspecialchars($b['kategori']); ?>" data-stok="<?= $b['jumlah']; ?>" data-nama="<?= htmlspecialchars($b['nama_barang']); ?>">
                            <?= htmlspecialchars($b['nama_barang']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    function filterBarang() {
        const kategoriDipilih = document.getElementById('kategoriSelect').value;
        const barangSelect = document.getElementById('barangSelect');
        const masterSelect = document.getElementById('masterBarangSelect');
        const sisaStokInput = document.getElementById('sisaStok');
        const inputJumlah = document.getElementById('jumlahKeluar');
        
        barangSelect.innerHTML = '';
        sisaStokInput.value = ''; 
        inputJumlah.max = ''; 
        
        if (kategoriDipilih === "") {
            barangSelect.add(new Option('-- Pilih Kategori Dahulu --', ''));
            barangSelect.disabled = true;
            return;
        }
        
        barangSelect.disabled = false;
        barangSelect.add(new Option('-- Pilih Aset Barang --', ''));
        
        for (let i = 0; i < masterSelect.options.length; i++) {
            let opsi = masterSelect.options[i];
            
            if (opsi.getAttribute('data-kategori') === kategoriDipilih) {
                let opsiBaru = document.createElement('option');
                opsiBaru.value = opsi.value;
                opsiBaru.text = opsi.getAttribute('data-nama');
                opsiBaru.setAttribute('data-stok', opsi.getAttribute('data-stok'));
                
                barangSelect.add(opsiBaru);
            }
        }
    }

    function tampilkanStok() {
        const barangSelect = document.getElementById('barangSelect');
        const sisaStokInput = document.getElementById('sisaStok');
        const inputJumlah = document.getElementById('jumlahKeluar');

        if (barangSelect.selectedIndex > 0) {
            const opsiDipilih = barangSelect.options[barangSelect.selectedIndex];
            const stokTersedia = opsiDipilih.getAttribute('data-stok');
            
            sisaStokInput.value = stokTersedia;
            inputJumlah.max = stokTersedia; 
            
            if(parseInt(stokTersedia) === 0) {
                inputJumlah.disabled = true;
                sisaStokInput.classList.replace('text-secondary', 'text-danger');
            } else {
                inputJumlah.disabled = false;
                sisaStokInput.classList.replace('text-danger', 'text-secondary');
            }
        } else {
            sisaStokInput.value = '';
            inputJumlah.max = '';
            inputJumlah.disabled = false;
        }
    }

    function konfirmasiHapus(event, url) {
        event.preventDefault(); 
        Swal.fire({
            title: 'Hapus Riwayat?',
            text: "Data yang dihapus tidak dapat dikembalikan. Stok barang akan otomatis dikembalikan!",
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

    // === INI ADALAH KODE UNTUK MEMUNCULKAN NOTIFIKASI HAPUS BERDASARKAN SESSION ===
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_SESSION['notif_hapus'])) : ?>
            <?php if ($_SESSION['notif_hapus'] == 'sukses') : ?>
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Riwayat berhasil dihapus dan stok telah dikembalikan.',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#198754'
                });
            <?php else : ?>
                Swal.fire({
                    title: 'Gagal!',
                    text: 'Terjadi kesalahan saat menghapus data.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#d33'
                });
            <?php endif; ?>
            
            // Hapus session setelah ditampilkan agar tidak muncul terus saat direfresh
            <?php unset($_SESSION['notif_hapus']); ?>
        <?php endif; ?>
    });
    </script>
</body>
</html>
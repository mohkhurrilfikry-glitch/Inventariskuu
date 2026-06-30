<?php
session_start();
require 'koneksi.php'; // Memanggil koneksi database Anda

$pesan = '';
$status = '';

if (isset($_POST['reset_password'])) {
    // Menggunakan username sesuai dengan struktur tabel 'user' Anda
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password_baru = mysqli_real_escape_string($conn, $_POST['password_baru']);
    
    // 1. Cek apakah username terdaftar di tabel 'user'
    $cek_user = mysqli_query($conn, "SELECT * FROM user WHERE username = '$username'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        // 2. Update password menggunakan teks biasa (tanpa MD5) agar sinkron dengan index.php Anda
        $update = mysqli_query($conn, "UPDATE user SET password = '$password_baru' WHERE username = '$username'");
        
        if ($update) {
            $status = 'success';
            $pesan = 'Password berhasil direset! Silakan login kembali.';
        } else {
            $status = 'error';
            $pesan = 'Gagal mereset password. Terjadi kesalahan sistem.';
        }
    } else {
        $status = 'error';
        $pesan = 'Username tidak ditemukan di dalam sistem!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - E-Inventaris</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            /* Menggunakan gradasi Hijau Tosca cerah selaras dengan latar belakang login */
            background: linear-gradient(135deg, #1d976c 0%, #17a2b8 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .reset-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        /* Tombol Utama Hijau Tosca */
        .btn-tosca {
            background: linear-gradient(135deg, #1d976c 0%, #148a60 100%);
            color: white;
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(29, 151, 108, 0.2);
        }
        .btn-tosca:hover {
            background: linear-gradient(135deg, #148a60 0%, #10724e 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(29, 151, 108, 0.3);
        }
        .form-control {
            padding: 12px 15px;
            border-radius: 12px;
            background-color: #ffffff;
            border: 1px solid #e9ecef;
            color: #2b3674;
        }
        .form-control:focus {
            border-color: #1d976c;
            box-shadow: 0 0 0 0.25rem rgba(29, 151, 108, 0.15);
        }
        .input-group-text {
            background-color: #ffffff;
            border: 1px solid #e9ecef;
            color: #1d976c; /* Icon berwarna tosca */
        }
        .link-tosca {
            color: #1d976c;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        .link-tosca:hover {
            color: #148a60;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="reset-card">
        <div class="text-center mb-4">
            <h3 class="fw-bold" style="color: #2b3674;">Reset Password</h3>
            <p class="text-muted small">Masukkan Username Anda dan buat Password baru yang ingin digunakan.</p>
        </div>

        <form action="" method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold" style="color: #2b3674;">Username Anda</label>
                <div class="input-group">
                    <span class="input-group-text" style="border-radius: 12px 0 0 12px;"><i class="bi bi-person-fill"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autocomplete="off" style="border-radius: 0 12px 12px 0;">
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label small fw-bold" style="color: #2b3674;">Password Baru</label>
                <div class="input-group">
                    <span class="input-group-text" style="border-radius: 12px 0 0 12px;"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password_baru" class="form-control" placeholder="Buat password baru" required minlength="4" style="border-radius: 0 12px 12px 0;">
                </div>
            </div>

            <button type="submit" name="reset_password" class="btn btn-tosca w-100 mb-3">
                <i class="bi bi-shield-lock-fill me-2"></i>Update Password
            </button>
            
            <div class="text-center">
                <a href="/" class="text-decoration-none small link-tosca">Kembali ke Halaman Login</a>
            </div>
        </form>
    </div>

    <?php if($status != ''): ?>
    <script>
        Swal.fire({
            icon: '<?= $status ?>',
            title: '<?= $status == "success" ? "Berhasil!" : "Gagal!" ?>',
            text: '<?= $pesan ?>',
            confirmButtonColor: '#1d976c'
        }).then((result) => {
            <?php if($status == 'success'): ?>
                // REDIRECT SETELAH KLIK OK DIUBAH MENJADI /
                if (result.isConfirmed) {
                    window.location.href = '/'; 
                }
            <?php endif; ?>
        });
    </script>
    <?php endif; ?>

</body>
</html>
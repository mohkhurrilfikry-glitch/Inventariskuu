<?php
session_start();
require 'koneksi.php';

// JIKA SUDAH LOGIN, ARAHKAN KE DASHBOARD
if (isset($_SESSION["login"])) {
    header("Location: dashboard");
    exit;
}

if (isset($_POST["login"])) {
    $username = mysqli_real_escape_string($conn, $_POST["username"]);
    $password = mysqli_real_escape_string($conn, $_POST["password"]);

    // Query menggunakan tabel 'user'
    $result = mysqli_query($conn, "SELECT * FROM user WHERE username = '$username' AND password = '$password'");

    if (mysqli_num_rows($result) === 1) {
        // Set session
        $_SESSION["login"] = true;
        
        // JIKA BERHASIL LOGIN, ARAHKAN KE DASHBOARD
        header("Location: dashboard");
        exit;
    }
    $error = true;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Inventaris - Login Modern</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <style>
        /* GLOBAL STYLES */
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #1d976c 0%, #17a2b8 100%); 
            color: #2b3674;
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }

        /* TATA LETAK SPLIT SCREEN */
        .split-screen {
            display: flex;
            width: 100%;
            height: 100vh;
        }

        .split-left {
            width: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.05);
        }

        .split-right {
            width: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ILUSTRASI 3D DI KOLOM KIRI */
        .split-left img {
            width: 80%;
            height: auto;
            object-fit: contain;
        }

        /* KARTU LOGIN MODERN DI KOLOM KANAN */
        .login-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 450px;
            padding: 40px;
            border: none;
            position: relative;
        }

        /* LOGO LENGKAP DI ATAS */
        .login-logo {
            width: 150px;
            height: auto;
            margin-bottom: 25px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }

        .login-card h3 { font-weight: 700; font-size: 28px; color: #2b3674; margin-bottom: 5px;}
        .login-card p { font-weight: 400; font-size: 14px; color: #a3aed1; margin-bottom: 30px;}

        /* FORMULIR INPUT */
        .input-group { 
            border-radius: 12px; 
            border: 1px solid #e9ecef;
            background-color: transparent;
            margin-bottom: 20px;
        }
        
        .input-group-text {
            background-color: transparent;
            border: none;
            color: #a3aed1;
            padding-right: 0;
            margin-left: 10px;
        }
        
        .form-control {
            background-color: transparent;
            border: none !important;
            border-radius: 12px !important;
            padding: 12px 15px;
            padding-left: 10px;
            font-size: 14px;
            color: #2b3674;
            height: auto;
        }

        .form-control:focus {
            background-color: transparent;
            box-shadow: none;
            border-color: #0d6efd;
        }

        /* TOMBOL MASUK */
        .btn-login {
            background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%); 
            color: white;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.2);
            margin-bottom: 20px;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #0b5ed7 0%, #0ac9e1 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
            color: white;
        }
        .btn-login i { font-size: 18px; }

        .form-check { margin-top: 0px; font-size: 14px;}
        .form-check-label { color: #a3aed1; }
        .form-check-input { border-radius: 4px; border: 1px solid #e9ecef; margin-top: 3px; }
        .form-check-input:checked { background-color: #0d6efd; border-color: #0d6efd; }
        
        .forget-link { color: #0d6efd; text-decoration: none; font-size: 14px; transition: color 0.3s ease; }
        .forget-link:hover { color: #0b5ed7; text-decoration: underline; }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.3);
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* RESPONSIF MOBILE */
        @media (max-width: 991px) {
            body { overflow: auto; height: auto; }
            .split-screen { flex-direction: column; height: auto; }
            .split-left { width: 100%; height: 30vh; background: rgba(255, 255, 255, 0.1); padding: 20px; }
            .split-right { width: 100%; padding: 40px 20px; min-height: 70vh; }
            .split-left img { width: 50%; } 
            .login-card { max-width: 100%; padding: 30px 20px; position: static; box-shadow: 0 5px 15px rgba(0,0,0,0.02); background: #ffffff;} 
        }
    </style>
</head>
<body>

    <div class="split-screen">
        <div class="split-left">
            <img src="Background.png" alt="Ilustrasi Modern 3D E-Inventaris">
        </div>

        <div class="split-right">
            <div class="login-card text-center shadow-lg">
                <img src="Logo.png" alt="E-Inventaris Sekolah Logo" class="login-logo">
                
                <h3 class="fw-bold">Selamat Datang!</h3>
                <p class="text-muted mb-4">Masuk ke sistem E-Inventaris Sekolah</p>

                <?php if(isset($error)) : ?>
                    <div class="alert-error fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>Username atau Password salah!</span>
                    </div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="input-group text-start">
                        <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Username" required autocomplete="off">
                    </div>
                    
                    <div class="input-group text-start align-items-center">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="inputPassword" class="form-control" placeholder="Password" required>
                        <span class="input-group-text pe-3" id="btnLihatPassword" style="cursor: pointer; margin-left: 0;">
                            <i class="bi bi-eye-slash" id="ikonMata"></i>
                        </span>
                    </div>

                    <button type="submit" name="login" class="btn btn-login w-100">
                        Masuk <i class="bi bi-box-arrow-in-right"></i>
                    </button>

                    <div class="d-flex justify-content-between align-items-center mb-0">
                        <div class="form-check text-start">
                            <input type="checkbox" class="form-check-input" id="remember">
                            <label class="form-check-label" for="remember">Ingat Saya</label>
                        </div>
                        <a href="lupa_password" class="forget-link small">Lupa password?</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const btnLihatPassword = document.getElementById('btnLihatPassword');
        const inputPassword = document.getElementById('inputPassword');
        const ikonMata = document.getElementById('ikonMata');

        btnLihatPassword.addEventListener('click', function () {
            const tipe = inputPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            inputPassword.setAttribute('type', tipe);
            ikonMata.classList.toggle('bi-eye');
            ikonMata.classList.toggle('bi-eye-slash');
        });
    </script>
</body>
</html>
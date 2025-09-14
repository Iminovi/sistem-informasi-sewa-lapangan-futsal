<?php
/**
 * ====================================================
 *                SISTEM LOGIN PENYEWAAN
 * ====================================================
 * @file      : login.php
 * @author    : [Nama Anda]
 * @version   : 1.1
 * @last_edit : 24-03-2025
 * ====================================================
 */

// Load konfigurasi sistem
require_once 'config.php';

// ====================== PROSES AUTENTIKASI ======================
// Redirect user yang sudah login
if (is_logged_in()) {
    $redirect_url = is_admin() ? 'admin.php' : 'home.php';
    header("Location: $redirect_url");
    exit;
}

// Proses data login jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Sanitasi input
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    try {
        // Gunakan prepared statement untuk keamanan
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND password = ? AND role = ?");
        $hashed_password = md5($password); // Hash password dengan MD5 (sementara)
        $stmt->bind_param("sss", $username, $hashed_password, $role);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Set session variables sesuai dengan sistem sebelumnya
            $_SESSION['id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            // Redirect berdasarkan role
            $target_page = ($user['role'] === 'admin') ? 'admin.php' : 'home.php';
            header("Location: $target_page");
            exit;
        } else {
            throw new Exception("Kombinasi username, password, dan role tidak valid!");
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Penyewaan</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
        }
        
        body {
            background-color: var(--secondary-color);
            height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .login-container {
            max-width: 400px;
            width: 100%;
            margin: 0 auto;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .login-header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .login-body {
            background-color: white;
            padding: 30px;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        
        .btn-login {
            background-color: var(--primary-color);
            color: white;
            width: 100%;
            padding: 10px;
            font-weight: 600;
        }
        
        .btn-login:hover {
            background-color: #3a5ccc;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-header">
                <h2><i class="bi bi-box-arrow-in-right"></i> LOGIN SISTEM</h2>
                <p class="mb-0">Rajawali Futsal</p>
            </div>
            
            <div class="login-body">
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" 
                               placeholder="Masukkan username" required autofocus>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Masukkan password" required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="role" class="form-label">Hak Akses</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="" selected disabled>Pilih role...</option>
                            <option value="admin">Administrator</option>
                            <option value="customer">Pelanggan</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="login" class="btn btn-login mb-3">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </button>
                    
                    <div class="text-center">
                        <p class="mb-0">Belum punya akun? 
                            <a href="register.php" class="text-decoration-none">Daftar disini</a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap Icons & JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
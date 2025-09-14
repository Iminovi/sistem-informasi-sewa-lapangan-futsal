<?php
/**
 * =====================================================
 *           ADMIN FIELD ADDITION DASHBOARD
 * =====================================================
 * @file       : tambah_lapangan.php
 * @author     : [Your Name]
 * @version    : 2.0
 * @last_update: [DD-MM-YYYY]
 * @description: Admin interface for adding new sports fields
 * =====================================================
 */

require_once 'config.php';

// Redirect non-admin users
if (!is_admin()) {
    header("Location: login.php");
    exit;
}

// Initialize messages
$messages = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_lapangan'])) {
    // Sanitize inputs
    $nama_lapangan = mysqli_real_escape_string($conn, $_POST['nama_lapangan']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $harga_per_jam = intval($_POST['harga_per_jam']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Validate inputs
    if (empty($nama_lapangan) || empty($deskripsi) || empty($harga_per_jam)) {
        $messages['error'] = "Semua field harus diisi!";
    } elseif ($harga_per_jam <= 0) {
        $messages['error'] = "Harga per jam harus lebih dari 0!";
    } else {
        // Prepare and execute query
        $query = "INSERT INTO lapangan (nama_lapangan, deskripsi, harga_per_jam, status) 
                  VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssis", $nama_lapangan, $deskripsi, $harga_per_jam, $status);
        
        if ($stmt->execute()) {
            $messages['success'] = "Lapangan berhasil ditambahkan!";
            // Clear form fields
            $_POST = array();
        } else {
            $messages['error'] = "Gagal menambahkan lapangan: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Tambah Lapangan</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
        }
        
        body {
            background-color: var(--secondary-color);
            font-family: 'Nunito', sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 0%, #224abe 100%);
            min-height: 100vh;
            color: white;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 5px;
        }
        
        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 600;
        }
        
        .form-container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-label {
            font-weight: 600;
        }
        
        .btn-submit {
            background-color: var(--primary-color);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
        }
        
        .btn-submit:hover {
            background-color: #3a5ccc;
        }
        
        .status-available {
            color: var(--success-color);
        }
        
        .status-unavailable {
            color: var(--danger-color);
        }
        
        /* Additional styling for better mobile experience */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
            }
            
            .form-container {
                padding: 0 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Navigation -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4><i class="fas fa-futbol"></i> Rajawalifutsal</h4>
                        <hr>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="admin.php">
                                <i class="fas fa-calendar-alt"></i> Kelola Penyewaan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pembayaran_admin.php">
                                <i class="fas fa-history"></i> Riwayat Pembayaran
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="lapangan_admin.php">
                                <i class="fas fa-map-marked-alt"></i> Kelola Lapangan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="tambah_lapangan.php">
                                <i class="fas fa-plus-circle"></i> Tambah Lapangan
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-plus-circle text-primary"></i> Tambah Lapangan Baru</h1>
                </div>
                
                <!-- Display Messages -->
                <?php if (!empty($messages)): ?>
                    <div class="alert alert-<?= isset($messages['success']) ? 'success' : 'danger' ?> alert-dismissible fade show">
                        <?= $messages['success'] ?? $messages['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Add Field Form -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-info-circle"></i> Informasi Lapangan
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="form-container">
                            <form method="post">
                                <div class="mb-3">
                                    <label for="nama_lapangan" class="form-label">Nama Lapangan</label>
                                    <input type="text" class="form-control" id="nama_lapangan" name="nama_lapangan" 
                                           value="<?= isset($_POST['nama_lapangan']) ? htmlspecialchars($_POST['nama_lapangan']) : '' ?>" required>
                                    <div class="form-text">Contoh: Lapangan A, Lapangan B, dll.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="deskripsi" class="form-label">Deskripsi</label>
                                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" required><?= isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : '' ?></textarea>
                                    <div class="form-text">Deskripsikan fasilitas dan spesifikasi lapangan.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="harga_per_jam" class="form-label">Harga per Jam (Rp)</label>
                                    <input type="number" class="form-control" id="harga_per_jam" name="harga_per_jam" 
                                           value="<?= isset($_POST['harga_per_jam']) ? htmlspecialchars($_POST['harga_per_jam']) : '' ?>" min="0" required>
                                    <div class="form-text">Harga sewa per jam dalam Rupiah.</div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="tersedia" class="status-available" <?= (isset($_POST['status']) && $_POST['status'] == 'tersedia') ? 'selected' : '' ?>>Tersedia</option>
                                        <option value="tidak tersedia" class="status-unavailable" <?= (isset($_POST['status']) && $_POST['status'] == 'tidak tersedia') ? 'selected' : '' ?>>Tidak Tersedia</option>
                                    </select>
                                    <div class="form-text">Status ketersediaan lapangan.</div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" name="tambah_lapangan" class="btn btn-submit">
                                        <i class="fas fa-save"></i> Simpan Lapangan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom Script -->
    <script>
        // Format price input
        document.getElementById('harga_per_jam').addEventListener('input', function(e) {
            // Remove non-numeric characters
            this.value = this.value.replace(/[^0-9]/g, '');
            
            // Add thousand separators for better readability
            if (this.value.length > 3) {
                let val = this.value.replace(/\./g, '');
                this.value = val.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            }
        });
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Focus on first field
            document.getElementById('nama_lapangan').focus();
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            let harga = document.getElementById('harga_per_jam').value;
            if (parseInt(harga.replace(/\./g, '')) <= 0) {
                alert('Harga per jam harus lebih dari 0!');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
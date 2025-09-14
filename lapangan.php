<?php
/**
 * =====================================================
 *               SPORTS FIELD LISTING PAGE
 * =====================================================
 * @file       : lapangan.php
 * @author     : [Your Name]
 * @version    : 2.0
 * @last_update: [DD-MM-YYYY]
 * @description: Field listing interface for users/admins
 * =====================================================
 */

require_once 'config.php';

// Redirect if not logged in
if (!is_logged_in()) {
    header("Location: login.php");
    exit;
}

// Get all fields data
$query = "SELECT * FROM lapangan ORDER BY status DESC, nama_lapangan ASC";
$result = mysqli_query($conn, $query) or die("Query failed: " . mysqli_error($conn));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Lapangan | SportsVenue</title>
    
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
        
        .navbar-custom {
            background-color: var(--primary-color);
        }
        
        .field-card {
            transition: transform 0.3s;
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            height: 100%;
        }
        
        .field-card:hover {
            transform: translateY(-5px);
        }
        
        .field-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px 10px 0 0;
            cursor: pointer;
            transition: opacity 0.3s;
        }
        
        .field-image:hover {
            opacity: 0.9;
        }
        
        .status-available {
            color: var(--success-color);
            font-weight: bold;
        }
        
        .status-unavailable {
            color: var(--danger-color);
            font-weight: bold;
        }
        
        .price-tag {
            font-weight: 600;
            color: var(--primary-color);
        }
        
        /* Image Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from {opacity: 0;}
            to {opacity: 1;}
        }
        
        .modal-content {
            display: block;
            max-width: 90%;
            max-height: 90%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border-radius: 5px;
        }
        
        .close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .close:hover {
            color: var(--primary-color);
        }
        
        .action-btn {
            width: 100%;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom mb-4">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-futbol"></i> SportsVenue
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= is_admin() ? 'admin.php' : 'penyewaan.php' ?>">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h3 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-map-marked-alt"></i> Daftar Lapangan
                </h3>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($result) === 0): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle"></i> Tidak ada lapangan yang tersedia saat ini.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card field-card h-100">
                                <?php if ($row['gambar']): ?>
                                    <img src="assets/uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                         class="field-image" 
                                         alt="<?= htmlspecialchars($row['nama_lapangan']) ?>"
                                         onclick="openModal('assets/uploads/<?= htmlspecialchars($row['gambar']) ?>')">
                                <?php else: ?>
                                    <div class="text-center py-5 bg-light">
                                        <i class="fas fa-image fa-4x text-muted"></i>
                                        <p class="mt-2 mb-0">Tidak ada gambar</p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($row['nama_lapangan']) ?></h5>
                                    <p class="card-text text-muted"><?= htmlspecialchars($row['deskripsi']) ?></p>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="price-tag">
                                            Rp <?= number_format($row['harga_per_jam'], 0, ',', '.') ?>/jam
                                        </span>
                                        <span class="<?= $row['status'] == 'tersedia' ? 'status-available' : 'status-unavailable' ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (!is_admin()): ?>
                                    <a href="penyewaan.php?lapangan_id=<?= $row['id'] ?>" 
                                       class="btn btn-primary action-btn <?= $row['status'] != 'tersedia' ? 'disabled' : '' ?>">
                                        <i class="fas fa-calendar-check"></i> Pesan Sekarang
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="modal">
        <span class="close" onclick="closeModal()">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Script -->
    <script>
        // Image modal functions
        function openModal(src) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            modal.style.display = 'block';
            modalImg.src = src;
        }

        function closeModal() {
            document.getElementById('imageModal').style.display = 'none';
        }
        
        // Close modal when clicking outside image
        window.onclick = function(event) {
            const modal = document.getElementById('imageModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Close modal with ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
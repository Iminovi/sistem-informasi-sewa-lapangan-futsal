<?php
require_once 'config.php';

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

// Ambil data lapangan
$query = "SELECT * FROM lapangan";
$lapangan_result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | SportsVenue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --light-color: #f8f9fc;
            --dark-color: #212529;
            --success-color: #4cc9f0;
        }
        
        body {
            background-color: var(--light-color);
            font-family: 'Poppins', sans-serif;
            color: var(--dark-color);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 60px 40px;
            border-radius: 15px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.3);
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .hero::after {
            content: '';
            position: absolute;
            bottom: -80px;
            left: -80px;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }
        
        .hero h1 {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        
        .hero p {
            font-size: 1.3rem;
            opacity: 0.9;
            max-width: 700px;
            margin: 0 auto 25px;
            position: relative;
            z-index: 1;
        }
        
        /* Navigation */
        .nav-buttons {
            margin-bottom: 40px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .btn-nav {
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-nav i {
            font-size: 1.1rem;
        }
        
        /* Cards */
        .section-title {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 30px;
            color: var(--dark-color);
            position: relative;
            display: inline-block;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--accent-color);
            border-radius: 2px;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(58, 59, 69, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(58, 59, 69, 0.2);
        }
        
        .card-img-top {
            height: 220px;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .card:hover .card-img-top {
            transform: scale(1.05);
        }
        
        .card-body {
            padding: 25px;
        }
        
        .card-title {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--primary-color);
        }
        
        .card-text {
            margin-bottom: 15px;
            color: #555;
        }
        
        .price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 20px;
            display: block;
        }
        
        .btn-book {
            background-color: var(--primary-color);
            border: none;
            border-radius: 50px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            width: fit-content;
        }
        
        .btn-book:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        /* Modal */
        .modal-content {
            border-radius: 15px;
            overflow: hidden;
            border: none;
        }
        
        .modal-header {
            background-color: var(--primary-color);
            color: white;
            border-bottom: none;
        }
        
        .modal-title {
            font-weight: 600;
        }
        
        .btn-close {
            filter: invert(1);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero {
                padding: 40px 20px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .nav-buttons {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Hero Section -->
        <div class="hero text-center">
            <h1>Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?>!</h1>
            <p>Temukan pengalaman bermain terbaik dengan fasilitas lapangan berkualitas tinggi di SportsVenue.</p>
            <a href="penyewaan.php" class="btn btn-light btn-lg mt-3 px-4 py-2" style="border-radius: 50px;">
                <i class="fas fa-calendar-plus me-2"></i> Pesan Sekarang
            </a>
        </div>

        <!-- Navigasi -->
        <div class="nav-buttons">
            <a href="penyewaan.php" class="btn btn-outline-primary btn-nav">
                <i class="fas fa-calendar-plus"></i> Pesan Lapangan
            </a>
            <a href="riwayat.php" class="btn btn-outline-primary btn-nav">
                <i class="fas fa-history"></i> Riwayat Penyewaan
            </a>
            <a href="profil.php" class="btn btn-outline-primary btn-nav">
                <i class="fas fa-user"></i> Profil Saya
            </a>
            <a href="logout.php" class="btn btn-outline-danger btn-nav">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <!-- Daftar Lapangan -->
        <h3 class="section-title">Lapangan Tersedia</h3>
        <div class="row g-4">
            <?php if ($lapangan_result->num_rows > 0): ?>
                <?php while ($lapangan = $lapangan_result->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card h-100">
                            <img src="assets/uploads/<?= htmlspecialchars($lapangan['gambar']) ?>" 
                                 class="card-img-top" 
                                 data-bs-toggle="modal" 
                                 data-bs-target="#imageModal" 
                                 data-img="assets/uploads/<?= htmlspecialchars($lapangan['gambar']) ?>" 
                                 alt="<?= htmlspecialchars($lapangan['nama_lapangan']) ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($lapangan['nama_lapangan']) ?></h5>
                                <p class="card-text"><?= htmlspecialchars($lapangan['deskripsi'] ?? 'Tidak ada deskripsi') ?></p>
                                <span class="price">Rp <?= number_format($lapangan['harga_per_jam'], 0, ',', '.') ?> /jam</span>
                                <a href="penyewaan.php?lapangan_id=<?= $lapangan['id'] ?>" class="btn btn-book">
                                    <i class="fas fa-calendar-plus"></i> Pesan Sekarang
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center py-4">
                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                        <h4>Belum ada lapangan tersedia saat ini</h4>
                        <p class="mb-0">Silakan hubungi admin untuk informasi lebih lanjut</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal untuk Zoom Gambar -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">Detail Gambar Lapangan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img src="" id="modalImage" class="img-fluid" alt="Gambar Lapangan">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle modal image zoom
        document.addEventListener('DOMContentLoaded', function() {
            const imageModal = document.getElementById('imageModal');
            if (imageModal) {
                imageModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const imgSrc = button.getAttribute('data-img');
                    const modalImage = imageModal.querySelector('#modalImage');
                    modalImage.src = imgSrc;
                    modalImage.alt = button.alt;
                });
            }
            
            // Smooth scroll untuk semua link
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });
        });
    </script>
</body>
</html>
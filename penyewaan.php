<?php
require_once 'config.php';

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

// Get field data
$query = "SELECT * FROM lapangan";
$lapangan_result = $conn->query($query);

// Generate time options in 24-hour format
function generateTimeOptions() {
    $options = [];
    for ($hour = 7; $hour <= 22; $hour++) { // Open from 07:00 to 22:00
        $time = sprintf("%02d:00", $hour);
        $options[] = $time;
    }
    return $options;
}

$time_options = generateTimeOptions();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lapangan_id = intval($_POST['lapangan_id']);
    $tanggal_sewa = $_POST['tanggal_sewa'];
    $jam_mulai = $_POST['jam_mulai'];
    $durasi = intval($_POST['durasi']); // Duration in hours

    // Calculate end time automatically
    $jam_mulai_int = (int) substr($jam_mulai, 0, 2);
    $jam_selesai_int = $jam_mulai_int + $durasi;
    $jam_selesai = sprintf("%02d:00", $jam_selesai_int);

    // Calculate total price
    $query = "SELECT harga_per_jam FROM lapangan WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $lapangan_id);
    $stmt->execute();
    $harga_per_jam = $stmt->get_result()->fetch_assoc()['harga_per_jam'];
    $total_harga = $durasi * $harga_per_jam;

    // Input validation
    if (empty($lapangan_id) || empty($tanggal_sewa) || empty($jam_mulai) || $durasi <= 0 || $jam_selesai_int > 23) {
        $error = "All fields must be filled correctly, and duration cannot exceed operational hours.";
    } else {
        // Check field availability
        $query = "SELECT COUNT(*) FROM penyewaan 
                  WHERE lapangan_id = ? AND tanggal_sewa = ? 
                  AND ((jam_mulai <= ? AND jam_selesai > ?) OR (jam_mulai < ? AND jam_selesai >= ?))";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("isssss", $lapangan_id, $tanggal_sewa, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_row()[0];

        if ($count > 0) {
            $error = "The field is already booked at that time.";
        } else {
            // Save booking
            $query = "INSERT INTO penyewaan (user_id, lapangan_id, tanggal_sewa, jam_mulai, jam_selesai, total_harga, status) 
                      VALUES (?, ?, ?, ?, ?, ?, 'belum_dibayar')";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("iisssi", $_SESSION['id'], $lapangan_id, $tanggal_sewa, $jam_mulai, $jam_selesai, $total_harga);
            if ($stmt->execute()) {
                $penyewaan_id = $conn->insert_id;
                header("Location: pembayaran.php?id=$penyewaan_id");
                exit;
            } else {
                $error = "Failed to save booking: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Field | SportsVenue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --light-color: #f8f9fc;
            --dark-color: #212529;
            --gray-color: #6c757d;
            --success-color: #4cc9f0;
            --danger-color: #e63946;
        }
        
        body {
            background-color: var(--light-color);
            font-family: 'Poppins', sans-serif;
            color: var(--dark-color);
            line-height: 1.6;
        }
        
        .booking-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header Styles */
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .booking-header h2 {
            color: var(--primary-color);
            font-weight: 700;
            margin: 0;
        }
        
        .nav-actions .btn {
            margin-left: 10px;
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 500;
        }
        
        /* Field Cards */
        .field-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(58, 59, 69, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 25px;
            overflow: hidden;
        }
        
        .field-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(58, 59, 69, 0.2);
        }
        
        .field-img {
            height: 180px;
            object-fit: cover;
            transition: transform 0.5s ease;
            cursor: pointer;
        }
        
        .field-card:hover .field-img {
            transform: scale(1.05);
        }
        
        .field-body {
            padding: 20px;
        }
        
        .field-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .field-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 10px;
        }
        
        .field-description {
            color: var(--gray-color);
            margin-bottom: 15px;
        }
        
        /* Booking Form */
        .booking-form {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(58, 59, 69, 0.1);
            padding: 30px;
            margin-top: 30px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .btn-book {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border: none;
            border-radius: 50px;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            width: 100%;
            margin-top: 20px;
        }
        
        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.4);
            color: white;
        }
        
        /* Availability Indicator */
        .availability-indicator {
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 5px;
            display: inline-block;
            margin-top: 5px;
        }
        
        .available {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success-color);
        }
        
        .booked {
            background-color: rgba(230, 57, 70, 0.1);
            color: var(--danger-color);
        }
        
        /* Total Price Display */
        .total-price {
            background: rgba(76, 201, 240, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            text-align: center;
            border: 1px dashed var(--success-color);
        }
        
        .total-label {
            font-size: 1rem;
            color: var(--gray-color);
            margin-bottom: 5px;
        }
        
        .total-amount {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        /* Modal Styles */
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
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .booking-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .nav-actions {
                margin-top: 15px;
                width: 100%;
            }
            
            .nav-actions .btn {
                width: 100%;
                margin: 5px 0;
            }
            
            .field-card {
                margin-bottom: 20px;
            }
            
            .booking-form {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <div class="booking-header">
            <h2><i class="fas fa-calendar-plus me-2"></i>Booking</h2>
            <div class="nav-actions">
                <a href="home.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
                <a href="logout.php" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </div>
        </div>

        <!-- Field Cards -->
        <div class="row">
            <div class="col-12">
                <h4 class="mb-4"><i class="fas fa-map-marker-alt me-2"></i>Lapangan Tersedia</h4>
            </div>
            
            <?php 
            $lapangan_result->data_seek(0); // Reset pointer
            while ($lapangan = $lapangan_result->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="field-card">
                    <img src="assets/uploads/<?= htmlspecialchars($lapangan['gambar']) ?>" 
                         class="field-img w-100" 
                         data-bs-toggle="modal" 
                         data-bs-target="#imageModal" 
                         data-img="assets/uploads/<?= htmlspecialchars($lapangan['gambar']) ?>" 
                         alt="<?= htmlspecialchars($lapangan['nama_lapangan']) ?>">
                    <div class="field-body">
                        <h5 class="field-title"><?= htmlspecialchars($lapangan['nama_lapangan']) ?></h5>
                        <div class="field-price">Rp <?= number_format($lapangan['harga_per_jam'], 0, ',', '.') ?>/hour</div>
                        <p class="field-description"><?= htmlspecialchars($lapangan['deskripsi'] ?? 'No description available') ?></p>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Booking Form -->
        <div class="booking-form">
            <h4 class="mb-4"><i class="fas fa-calendar-check me-2"></i>Booking Information</h4>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="lapangan_id" class="form-label">pilih Lapangan</label>
                        <select name="lapangan_id" id="lapangan_id" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <?php 
                            $lapangan_result->data_seek(0); // Reset pointer
                            while ($lapangan = $lapangan_result->fetch_assoc()): ?>
                                <option value="<?= $lapangan['id'] ?>" data-harga="<?= $lapangan['harga_per_jam'] ?>">
                                    <?= htmlspecialchars($lapangan['nama_lapangan']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_sewa" class="form-label">Tanggal Booking</label>
                        <input type="date" name="tanggal_sewa" id="tanggal_sewa" class="form-control" min="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="jam_mulai" class="form-label">Waktu Mulai</label>
                        <select name="jam_mulai" id="jam_mulai" class="form-select" required>
                            <option value="">-- Select Time --</option>
                            <?php foreach ($time_options as $time): ?>
                                <option value="<?= $time ?>"><?= $time ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="availability" class="availability-indicator"></div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="durasi" class="form-label">Durasi (jam)</label>
                        <select name="durasi" id="durasi" class="form-select" required>
                            <option value="">-- Select Duration --</option>
                            <option value="1">1 jam</option>
                            <option value="2">2 jam</option>
                            <option value="3">3 jam</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="jam_selesai" class="form-label">Selesai</label>
                        <input type="text" id="jam_selesai" class="form-control" readonly>
                    </div>
                </div>
                
                <div class="total-price">
                    <div class="total-label">Total Harga</div>
                    <div class="total-amount" id="total_harga">Rp 0</div>
                </div>
                
                <button type="submit" class="btn btn-book">
                    <i class="fas fa-calendar-check me-2"></i> Booking Sekarang
                </button>
            </form>
        </div>
    </div>

    <!-- Modal for Image Zoom -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">Field Image</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img src="" id="modalImage" class="img-fluid" alt="Field Image">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const lapanganSelect = document.getElementById('lapangan_id');
        const tanggalSewaInput = document.getElementById('tanggal_sewa');
        const jamMulaiSelect = document.getElementById('jam_mulai');
        const durasiSelect = document.getElementById('durasi');
        const jamSelesaiInput = document.getElementById('jam_selesai');
        const totalHargaDisplay = document.getElementById('total_harga');
        const availabilityIndicator = document.getElementById('availability');

        // Calculate and display total price
        function calculateTotal() {
            const hargaPerJam = parseInt(lapanganSelect.selectedOptions[0]?.dataset.harga || 0);
            const durasi = parseInt(durasiSelect.value || 0);

            if (hargaPerJam && durasi) {
                const total = durasi * hargaPerJam;
                totalHargaDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');
            } else {
                totalHargaDisplay.textContent = 'Rp 0';
            }
        }

        // Calculate and display end time
        function calculateEndTime() {
            const jamMulai = jamMulaiSelect.value;
            const durasi = parseInt(durasiSelect.value || 0);

            if (jamMulai && durasi) {
                const jamMulaiInt = parseInt(jamMulai.split(':')[0]);
                const jamSelesaiInt = jamMulaiInt + durasi;
                const jamSelesai = jamSelesaiInt.toString().padStart(2, '0') + ':00';
                jamSelesaiInput.value = jamSelesai;
            } else {
                jamSelesaiInput.value = '';
            }
        }

        // Check field availability
        async function checkAvailability() {
            const lapanganId = lapanganSelect.value;
            const tanggalSewa = tanggalSewaInput.value;
            const jamMulai = jamMulaiSelect.value;
            const durasi = parseInt(durasiSelect.value || 0);

            if (lapanganId && tanggalSewa && jamMulai && durasi) {
                const jamMulaiInt = parseInt(jamMulai.split(':')[0]);
                const jamSelesaiInt = jamMulaiInt + durasi;
                const jamSelesai = jamSelesaiInt.toString().padStart(2, '0') + ':00';

                try {
                    const response = await fetch('check_availability.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `lapangan_id=${lapanganId}&tanggal_sewa=${tanggalSewa}&jam_mulai=${jamMulai}&jam_selesai=${jamSelesai}`
                    });
                    
                    if (response.ok) {
                        const result = await response.text();
                        if (result === 'available') {
                            availabilityIndicator.textContent = 'Tersedia';
                            availabilityIndicator.className = 'availability-indicator available';
                        } else {
                            availabilityIndicator.textContent = 'Booked';
                            availabilityIndicator.className = 'availability-indicator booked';
                        }
                    } else {
                        availabilityIndicator.textContent = '';
                        availabilityIndicator.className = 'availability-indicator';
                    }
                } catch (error) {
                    console.error('Error checking availability:', error);
                }
            } else {
                availabilityIndicator.textContent = '';
                availabilityIndicator.className = 'availability-indicator';
            }
        }

        // Event listeners
        lapanganSelect.addEventListener('change', () => {
            calculateTotal();
            checkAvailability();
        });

        tanggalSewaInput.addEventListener('change', checkAvailability);

        jamMulaiSelect.addEventListener('change', () => {
            calculateEndTime();
            calculateTotal();
            checkAvailability();
        });

        durasiSelect.addEventListener('change', () => {
            calculateEndTime();
            calculateTotal();
            checkAvailability();
        });

        // Handle modal image zoom
        document.querySelectorAll('.field-img').forEach(img => {
            img.addEventListener('click', function() {
                const imgSrc = this.getAttribute('data-img');
                document.getElementById('modalImage').src = imgSrc;
            });
        });
    </script>
</body>
</html>
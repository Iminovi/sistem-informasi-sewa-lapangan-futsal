<?php
require_once 'config.php';

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}
$query = "SELECT p.*, l.nama_lapangan, pb.status_pembayaran, pb.payment_type, pb.order_id 
          FROM penyewaan p
          JOIN lapangan l ON p.lapangan_id = l.id
          LEFT JOIN pembayaran pb ON p.id = pb.penyewaan_id
          WHERE p.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$result = $stmt->get_result();

// Query to fetch booking history
$query = "SELECT p.*, l.nama_lapangan, l.gambar, pb.status_pembayaran, pb.payment_type, pb.snap_token 
          FROM penyewaan p
          JOIN lapangan l ON p.lapangan_id = l.id
          LEFT JOIN pembayaran pb ON p.id = pb.penyewaan_id
          WHERE p.user_id = ?
          ORDER BY p.tanggal_sewa DESC, p.jam_mulai DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['id']);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History Booking | Rajawali Futsal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --warning-color: #ffbe0b;
            --danger-color: #e63946;
            --light-color: #f8f9fc;
            --dark-color: #212529;
            --gray-color: #6c757d;
        }
        
        body {
            background-color: var(--light-color);
            font-family: 'Poppins', sans-serif;
            color: var(--dark-color);
            line-height: 1.6;
        }
        
        .history-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header Styles */
        .history-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .history-header h2 {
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
        
        /* Booking Card Styles */
        .booking-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(58, 59, 69, 0.1);
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .booking-card:hover {
            transform: translateY(-5px);
        }
        
        .booking-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .booking-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
        }
        
        .booking-date {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .booking-body {
            padding: 20px;
            background: white;
        }
        
        .booking-details {
            display: flex;
            margin-bottom: 15px;
        }
        
        .booking-image {
            width: 120px;
            height: 90px;
            object-fit: cover;
            border-radius: 10px;
            margin-right: 20px;
        }
        
        .booking-info {
            flex: 1;
        }
        
        .field-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .booking-time {
            display: flex;
            margin-bottom: 10px;
        }
        
        .time-item {
            margin-right: 20px;
        }
        
        .time-label {
            font-size: 0.8rem;
            color: var(--gray-color);
            margin-bottom: 3px;
        }
        
        .time-value {
            font-weight: 500;
        }
        
        .booking-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: rgba(248, 249, 252, 0.8);
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .payment-info {
            display: flex;
            align-items: center;
        }
        
        .payment-status {
            padding: 5px 12px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.85rem;
            margin-right: 15px;
        }
        
        .status-paid {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success-color);
        }
        
        .status-pending {
            background-color: rgba(255, 190, 11, 0.1);
            color: var(--warning-color);
        }
        
        .status-unpaid {
            background-color: rgba(230, 57, 70, 0.1);
            color: var(--danger-color);
        }
        
        .payment-method {
            font-size: 0.9rem;
            color: var(--gray-color);
        }
        
        .payment-amount {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .booking-actions .btn {
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .btn-pay {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            box-shadow: 0 3px 10px rgba(67, 97, 238, 0.2);
        }
        
        .btn-pay:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(58, 59, 69, 0.1);
        }
        
        .empty-icon {
            font-size: 3rem;
            color: var(--gray-color);
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-text {
            font-size: 1.2rem;
            color: var(--gray-color);
            margin-bottom: 20px;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .history-header {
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
            
            .booking-details {
                flex-direction: column;
            }
            
            .booking-image {
                width: 100%;
                height: auto;
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .booking-footer {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .booking-actions {
                margin-top: 15px;
                width: 100%;
            }
            
            .booking-actions .btn {
                width: 100%;
                margin: 5px 0;
            }
        }
    </style>
</head>
<body>
    <div class="history-container">
        <div class="history-header">
            <h2><i class="fas fa-history me-2"></i>Booking History</h2>
            <div class="nav-actions">
                <a href="home.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i> Kembali
                </a>
                <a href="logout.php" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </div>
        </div>

        <?php if ($result->num_rows == 0): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-calendar-times"></i>
                </div>
                <h4 class="empty-text">No Booking History Found</h4>
                <a href="penyewaan.php" class="btn btn-primary">
                    <i class="fas fa-calendar-plus me-2"></i> Book a Field Now
                </a>
            </div>
        <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="booking-card">
                    <div class="booking-header">
                        <div>
                            <h5 class="booking-title"><?= htmlspecialchars($row['nama_lapangan']) ?></h5>
                            <div class="booking-date"><?= $row['tanggal_sewa'] ?></div>
                        </div>
                        <div class="booking-id">#<?= $row['id'] ?></div>
                    </div>
                    
                    <div class="booking-body">
                        <div class="booking-details">
                            <img src="assets/uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                 class="booking-image" 
                                 alt="<?= htmlspecialchars($row['nama_lapangan']) ?>">
                            <div class="booking-info">
                                <div class="field-name"><?= htmlspecialchars($row['nama_lapangan']) ?></div>
                                <div class="booking-time">
                                    <div class="time-item">
                                        <div class="time-label">Waktu Mulai</div>
                                        <div class="time-value"><?= $row['jam_mulai'] ?></div>
                                    </div>
                                    <div class="time-item">
                                        <div class="time-label">Selesai</div>
                                        <div class="time-value"><?= $row['jam_selesai'] ?></div>
                                    </div>
                                    <div class="time-item">
                                        <div class="time-label">Durasi</div>
                                        <div class="time-value">
                                            <?php 
                                                $start = new DateTime($row['jam_mulai']);
                                                $end = new DateTime($row['jam_selesai']);
                                                $diff = $start->diff($end);
                                                echo $diff->h . 'h ' . ($diff->i > 0 ? $diff->i . 'm' : '');
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="booking-footer">
                        <div class="payment-info">
                            <?php if ($row['status_pembayaran'] === 'settlement'): ?>
                                <span class="payment-status status-paid">
                                    <i class="fas fa-check-circle me-1"></i> Dibayar
                                </span>
                                <span class="payment-method">
                                    <?= htmlspecialchars($row['payment_type'] ?: 'Unknown') ?>
                                </span>
                            <?php elseif ($row['status_pembayaran'] === 'pending'): ?>
                                <span class="payment-status status-pending">
                                    <i class="fas fa-clock me-1"></i> Pending
                                </span>
                                <span class="payment-method">
                                    <?= htmlspecialchars($row['payment_type'] ?: 'Processing') ?>
                                </span>
                            <?php else: ?>
                                <span class="payment-status status-unpaid">
                                    <i class="fas fa-times-circle me-1"></i> Unpaid
                                </span>
                                <span class="payment-method">
                                    Not paid yet
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="payment-amount">
                            Rp <?= number_format($row['total_harga'], 0, ',', '.') ?>
                        </div>
                        
                        <div class="booking-actions">
                            <?php if ($row['status_pembayaran'] === 'pending' && !empty($row['snap_token'])): ?>
                                <button class="btn btn-pay pay-now" 
                                        data-token="<?= htmlspecialchars($row['snap_token']) ?>" 
                                        data-id="<?= $row['id'] ?>">
                                    <i class="fas fa-wallet me-1"></i> Bayar Sekarang
                                </button>
                            <?php endif; ?>
                            <a href="invoice.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary">
                                <i class="fas fa-file-invoice me-1"></i> Kuitansi
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="SB-Mid-client-cUTUo9FquzrzINro"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.pay-now').forEach(button => {
            button.addEventListener('click', function() {
                const snapToken = this.getAttribute('data-token');
                const penyewaanId = this.getAttribute('data-id');
                
                // Show loading state
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';
                this.disabled = true;
                
                snap.pay(snapToken, {
                    onSuccess: function(result) {
                        window.location.href = 'pembayaran.php?id=' + penyewaanId + '&status=success&payment_type=' + 
                                              encodeURIComponent(result.payment_type);
                    },
                    onPending: function(result) {
                        window.location.href = 'pembayaran.php?id=' + penyewaanId + '&status=pending&payment_type=' + 
                                              encodeURIComponent(result.payment_type);
                    },
                    onError: function(result) {
                        alert('Payment failed: ' + result.status_message);
                        button.innerHTML = originalText;
                        button.disabled = false;
                    },
                    onClose: function() {
                        button.innerHTML = originalText;
                        button.disabled = false;
                    }
                });
            });
        });
    </script>
</body>
</html>
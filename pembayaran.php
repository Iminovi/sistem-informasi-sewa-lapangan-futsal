<?php
require_once 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: penyewaan.php");
    exit;
}

// Get booking details
$penyewaan_id = intval($_GET['id']);
$query = "SELECT p.*, l.nama_lapangan, l.gambar 
          FROM penyewaan p
          JOIN lapangan l ON p.lapangan_id = l.id
          WHERE p.id=? AND p.user_id=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $penyewaan_id, $_SESSION['id']);
$stmt->execute();
$result = $stmt->get_result();
$penyewaan = $result->fetch_assoc();

if (!$penyewaan) {
    die("<div class='alert alert-danger'>Penyewaan tidak ditemukan!</div>");
}

// Include Midtrans library
require_once dirname(__FILE__) . '/vendor/autoload.php';
\Midtrans\Config::$serverKey = 'SB-Mid-server-dYfDKx8eCCuWK3mZIk8dpe2x';
\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;

// Function to generate unique order_id
function generateUniqueOrderId($penyewaan_id, $conn) {
    do {
        $order_id = 'ORDER-' . $penyewaan_id . '-' . time() . '-' . rand(1000, 9999);
        $query = "SELECT COUNT(*) FROM pembayaran WHERE order_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $order_id);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_row()[0];
    } while ($count > 0);
    return $order_id;
}

// Function to generate receipt
function generateReceipt($penyewaan, $order_id, $payment_type) {
    $payment_icon = '';
    switch(strtolower($payment_type)) {
        case 'credit_card':
            $payment_icon = 'fa-credit-card';
            break;
        case 'gopay':
        case 'shopeepay':
        case 'qris':
            $payment_icon = 'fa-mobile-alt';
            break;
        case 'bank_transfer':
            $payment_icon = 'fa-university';
            break;
        default:
            $payment_icon = 'fa-wallet';
    }

    return "
        <div class='receipt-container'>
            <div class='card shadow-lg receipt-content'>
                <div class='card-header bg-success text-white'>
                    <div class='d-flex justify-content-between align-items-center'>
                        <h3 class='card-title mb-0'><i class='fas fa-check-circle me-2'></i> Pembayaran Berhasil</h3>
                        <span class='badge bg-light text-dark'><i class='fas $payment_icon me-1'></i> " . htmlspecialchars($payment_type) . "</span>
                    </div>
                </div>
                <div class='card-body'>
                    <div class='row mb-4'>
                        <div class='col-md-6'>
                            <div class='receipt-section'>
                                <h5 class='section-title'><i class='fas fa-receipt me-2'></i>Detail Transaksi</h5>
                                <div class='receipt-item'>
                                    <span class='receipt-label'>Order ID:</span>
                                    <span class='receipt-value'>$order_id</span>
                                </div>
                                <div class='receipt-item'>
                                    <span class='receipt-label'>Tanggal:</span>
                                    <span class='receipt-value'>" . date('d/m/Y H:i:s') . "</span>
                                </div>
                                <div class='receipt-item'>
                                    <span class='receipt-label'>Status:</span>
                                    <span class='receipt-value badge bg-success'>LUNAS</span>
                                </div>
                            </div>
                        </div>
                        <div class='col-md-6'>
                            <div class='receipt-section'>
                                <h5 class='section-title'><i class='fas fa-calendar-alt me-2'></i>Detail Penyewaan</h5>
                                <div class='receipt-item'>
                                    <span class='receipt-label'>Lapangan:</span>
                                    <span class='receipt-value'>" . htmlspecialchars($penyewaan['nama_lapangan']) . "</span>
                                </div>
                                <div class='receipt-item'>
                                    <span class='receipt-label'>Tanggal:</span>
                                    <span class='receipt-value'>" . $penyewaan['tanggal_sewa'] . "</span>
                                </div>
                                <div class='receipt-item'>
                                    <span class='receipt-label'>Jam:</span>
                                    <span class='receipt-value'>" . $penyewaan['jam_mulai'] . " - " . $penyewaan['jam_selesai'] . "</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class='total-payment'>
                        <div class='total-label'>Total Pembayaran</div>
                        <div class='total-amount'>Rp " . number_format($penyewaan['total_harga'], 0, ',', '.') . "</div>
                    </div>
                    
                    <div class='thank-you-message'>
                        <i class='fas fa-heart text-danger me-2'></i> Terima kasih telah menggunakan SportsVenue!
                    </div>
                    
                    <div class='d-flex justify-content-center mt-4'>
                        <a href='riwayat.php' class='btn btn-primary btn-action no-print'>
                            <i class='fas fa-history me-2'></i> Lihat Riwayat
                        </a>
                        <button onclick='window.print()' class='btn btn-outline-primary btn-action ms-3 no-print'>
                            <i class='fas fa-print me-2'></i> Cetak Kuitansi
                        </button>
                        <a href='invoice.php?id=".$penyewaan['id']."' class='btn btn-outline-success btn-action ms-3 no-print'>
                            <i class='fas fa-file-invoice me-2'></i> Lihat Invoice
                        </a>
                    </div>
                </div>
                <div class='card-footer text-muted text-center'>
                    <small>Silakan simpan bukti pembayaran ini sebagai referensi</small>
                </div>
            </div>
        </div>
    ";
}

// Check existing payment status
$query = "SELECT order_id, status_pembayaran, payment_type, snap_token FROM pembayaran WHERE penyewaan_id = ? LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $penyewaan_id);
$stmt->execute();
$payment_result = $stmt->get_result();
$existing_payment = $payment_result->fetch_assoc();

$snapToken = $existing_payment['snap_token'] ?? '';
$kuitansi = '';
$order_id = $existing_payment['order_id'] ?? generateUniqueOrderId($penyewaan_id, $conn);

// Handle page logic
if ($existing_payment && $existing_payment['status_pembayaran'] === 'settlement') {
    $order_id = $existing_payment['order_id'];
    $payment_type = $existing_payment['payment_type'] ?? 'unknown';
    $kuitansi = generateReceipt($penyewaan, $order_id, $payment_type);
} elseif (isset($_GET['status']) && $_GET['status'] === 'success') {
    $payment_type = isset($_GET['payment_type']) ? $_GET['payment_type'] : 'unknown';

    // Update status penyewaan
    $query = "UPDATE penyewaan SET status = 'dibayar' WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $penyewaan_id);
    $stmt->execute();

    // Update atau insert status pembayaran
    if ($existing_payment) {
        $order_id = $existing_payment['order_id'];
        $query = "UPDATE pembayaran SET status_pembayaran = 'settlement', payment_type = ? 
                  WHERE penyewaan_id = ? AND order_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sis", $payment_type, $penyewaan_id, $order_id);
    } else {
        $query = "INSERT INTO pembayaran (penyewaan_id, order_id, jumlah, snap_token, status_pembayaran, payment_type) 
                  VALUES (?, ?, ?, ?, 'settlement', ?)";
        $stmt = $conn->prepare($query);
        $snapToken = '';
        $stmt->bind_param("isiss", $penyewaan_id, $order_id, $penyewaan['total_harga'], $snapToken, $payment_type);
    }
    $stmt->execute();

    $kuitansi = generateReceipt($penyewaan, $order_id, $payment_type);
} elseif (!$existing_payment) {
    $params = [
        'transaction_details' => [
            'order_id' => $order_id,
            'gross_amount' => $penyewaan['total_harga'],
        ],
        'item_details' => [
            [
                'id' => $penyewaan_id,
                'price' => $penyewaan['total_harga'],
                'quantity' => 1,
                'name' => 'Sewa Lapangan ' . $penyewaan['nama_lapangan'],
                'description' => 'Sewa tanggal ' . $penyewaan['tanggal_sewa'] . 
                                ' jam ' . $penyewaan['jam_mulai'] . '-' . $penyewaan['jam_selesai']
            ]
        ]
    ];

    $email = isset($_SESSION['email']) ? trim($_SESSION['email']) : '';
    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $params['customer_details'] = [
            'first_name' => $_SESSION['nama'] ?? 'Pelanggan',
            'email' => $email,
            'phone' => isset($_SESSION['telepon']) ? $_SESSION['telepon'] : '',
        ];
    }

    try {
        $snapToken = \Midtrans\Snap::getSnapToken($params);
        $query = "INSERT INTO pembayaran (penyewaan_id, order_id, jumlah, snap_token, status_pembayaran) 
                  VALUES (?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("isis", $penyewaan_id, $order_id, $penyewaan['total_harga'], $snapToken);
        $stmt->execute();
    } catch (Exception $e) {
        die("<div class='alert alert-danger'>Error processing payment: " . $e->getMessage() . "</div>");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran | SportsVenue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --light-color: #f8f9fc;
            --dark-color: #212529;
            --gray-color: #6c757d;
            --danger-color: #e63946;
        }
        
        body {
            background-color: var(--light-color);
            font-family: 'Poppins', sans-serif;
            color: var(--dark-color);
            line-height: 1.6;
        }
        
        .payment-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Payment Card Styles */
        .payment-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(58, 59, 69, 0.1);
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .payment-card:hover {
            transform: translateY(-5px);
        }
        
        .payment-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            position: relative;
        }
        
        .payment-header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 0;
            width: 100%;
            height: 20px;
            background: white;
            border-radius: 20px 20px 0 0;
        }
        
        /* Receipt Styles */
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .receipt-content {
            border-radius: 15px;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .receipt-section {
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid rgba(67, 97, 238, 0.2);
        }
        
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .receipt-label {
            font-weight: 500;
            color: var(--gray-color);
        }
        
        .receipt-value {
            font-weight: 500;
        }
        
        .total-payment {
            background: rgba(76, 201, 240, 0.1);
            border-radius: 10px;
            padding: 20px;
            margin: 30px 0;
            text-align: center;
            border: 1px dashed var(--success-color);
        }
        
        .total-label {
            font-size: 1.1rem;
            color: var(--gray-color);
            margin-bottom: 5px;
        }
        
        .total-amount {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .thank-you-message {
            text-align: center;
            font-size: 1.2rem;
            color: var(--gray-color);
            margin: 20px 0;
            padding: 15px;
            background: rgba(248, 249, 252, 0.8);
            border-radius: 8px;
        }
        
        /* Button Styles */
        .btn-pay {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            border: none;
            border-radius: 50px;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-pay:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.4);
            color: white;
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
        }
        
        .btn-action i {
            margin-right: 8px;
        }
        
        /* Payment Methods */
        .payment-method {
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            transition: all 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .payment-method:hover {
            background: rgba(248, 249, 252, 0.8);
            border-color: rgba(67, 97, 238, 0.2);
            transform: translateY(-5px);
        }
        
        .payment-method i {
            font-size: 2.5rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .payment-method p {
            font-weight: 500;
            margin-bottom: 0;
            color: var(--dark-color);
        }
        
        /* Status Badges */
        .badge-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }
        
        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }
            .receipt-content, .receipt-content * {
                visibility: visible;
            }
            .receipt-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                border: none;
                box-shadow: none;
            }
            .no-print {
                display: none !important;
            }
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .payment-container {
                padding: 10px;
            }
            
            .btn-pay {
                padding: 12px 30px;
                font-size: 1rem;
                width: 100%;
                margin-bottom: 15px;
            }
            
            .total-amount {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="payment-container">
            <?php if ($kuitansi): ?>
                <?= $kuitansi ?>
            <?php else: ?>
                <div class="card payment-card mb-5">
                    <div class="card-header payment-header">
                        <h3 class="m-0 text-center"><i class="fas fa-credit-card me-2"></i> Proses Pembayaran</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="booking-details p-4">
                                    <h4 class="mb-4"><i class="fas fa-calendar-check me-2"></i>Detail Penyewaan</h4>
                                    
                                    <div class="d-flex align-items-center mb-4">
                                        <img src="assets/uploads/<?= htmlspecialchars($penyewaan['gambar']) ?>" 
                                             class="img-thumbnail rounded me-3" 
                                             style="width: 100px; height: 70px; object-fit: cover;"
                                             alt="<?= htmlspecialchars($penyewaan['nama_lapangan']) ?>">
                                        <div>
                                            <h5 class="mb-1"><?= htmlspecialchars($penyewaan['nama_lapangan']) ?></h5>
                                            <small class="text-muted">ID: <?= $penyewaan_id ?></small>
                                        </div>
                                    </div>
                                    
                                    <div class="detail-item mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">Tanggal</span>
                                            <span class="fw-bold"><?= $penyewaan['tanggal_sewa'] ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="detail-item mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">Jam Sewa</span>
                                            <span class="fw-bold"><?= $penyewaan['jam_mulai'] ?> - <?= $penyewaan['jam_selesai'] ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="detail-item mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">Durasi</span>
                                            <span class="fw-bold">
                                                <?php 
                                                    $start = new DateTime($penyewaan['jam_mulai']);
                                                    $end = new DateTime($penyewaan['jam_selesai']);
                                                    $diff = $start->diff($end);
                                                    echo $diff->h . ' jam ' . ($diff->i > 0 ? $diff->i . ' menit' : '');
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-6">
                                <div class="payment-summary p-4">
                                    <h4 class="mb-4"><i class="fas fa-file-invoice-dollar me-2"></i>Ringkasan Pembayaran</h4>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Order ID</span>
                                        <span class="fw-bold"><?= $order_id ?></span>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-muted">Status</span>
                                        <span class="badge badge-pending py-2 px-3">
                                            <i class="fas fa-clock me-1"></i> Menunggu Pembayaran
                                        </span>
                                    </div>
                                    
                                    <div class="divider my-4" style="border-top: 1px dashed #ddd;"></div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted">Subtotal</span>
                                        <span>Rp <?= number_format($penyewaan['total_harga'], 0, ',', '.') ?></span>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted">Pajak</span>
                                        <span>Rp 0</span>
                                    </div>
                                    
                                    <div class="divider my-3" style="border-top: 1px dashed #ddd;"></div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <span class="fw-bold">Total Pembayaran</span>
                                        <span class="fw-bold text-primary" style="font-size: 1.2rem;">
                                            Rp <?= number_format($penyewaan['total_harga'], 0, ',', '.') ?>
                                        </span>
                                    </div>
                                    
                                    <div class="text-center mt-4">
                                        <button id="pay-button" class="btn btn-pay mb-3">
                                            <i class="fas fa-wallet me-2"></i> Lanjutkan Pembayaran
                                        </button>
                                        <a href="riwayat.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left me-2"></i> Bayar Nanti
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card payment-card">
                    <div class="card-header bg-white py-3">
                        <h5 class="m-0"><i class="fas fa-wallet me-2"></i>Metode Pembayaran yang Tersedia</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 col-6 mb-4">
                                <div class="payment-method">
                                    <i class="fas fa-credit-card"></i>
                                    <p>Kartu Kredit</p>
                                    <small class="text-muted">Visa, Mastercard</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-4">
                                <div class="payment-method">
                                    <i class="fas fa-mobile-alt"></i>
                                    <p>E-Wallet</p>
                                    <small class="text-muted">Gopay, OVO, Dana</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-4">
                                <div class="payment-method">
                                    <i class="fas fa-university"></i>
                                    <p>Transfer Bank</p>
                                    <small class="text-muted">BCA, Mandiri, BRI</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-4">
                                <div class="payment-method">
                                    <i class="fas fa-store"></i>
                                    <p>Gerai Retail</p>
                                    <small class="text-muted">Alfamart, Indomaret</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="SB-Mid-client-cUTUo9FquzrzINro"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        <?php if (!$kuitansi): ?>
        document.getElementById('pay-button').onclick = function() {
            // Show loading indicator
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Memproses...';
            this.disabled = true;
            
            snap.pay('<?= $snapToken ?>', {
                onSuccess: function(result) {
                    window.location.href = 'pembayaran.php?id=<?= $penyewaan_id ?>&status=success&payment_type=' + 
                                          encodeURIComponent(result.payment_type);
                },
                onPending: function(result) {
                    window.location.href = 'pembayaran.php?id=<?= $penyewaan_id ?>&status=pending&payment_type=' + 
                                          encodeURIComponent(result.payment_type);
                },
                onError: function(result) {
                    alert('Pembayaran gagal: ' + result.status_message);
                    document.getElementById('pay-button').innerHTML = '<i class="fas fa-wallet me-2"></i> Lanjutkan Pembayaran';
                    document.getElementById('pay-button').disabled = false;
                },
                onClose: function() {
                    document.getElementById('pay-button').innerHTML = '<i class="fas fa-wallet me-2"></i> Lanjutkan Pembayaran';
                    document.getElementById('pay-button').disabled = false;
                }
            });
        };
        <?php endif; ?>
    </script>
</body>
</html>
<?php
/**
 * =====================================================
 *           ADMIN RENTAL MANAGEMENT DASHBOARD
 * =====================================================
 * @file       : admin.php
 * @author     : [Your Name]
 * @version    : 3.0
 * @last_update: [DD-MM-YYYY]
 * @description: Modern admin interface for rental management
 * =====================================================
 */

require_once 'config.php';

// Redirect non-admin users
if (!is_admin()) {
    header("Location: login.php");
    exit;
}

// ==================== RENTAL MANAGEMENT ====================
$messages = [];

// Update rental status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $penyewaan_id = intval($_POST['penyewaan_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $query = "UPDATE penyewaan SET status=? WHERE id=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $status, $penyewaan_id);
    
    if ($stmt->execute()) {
        $messages['success'] = "Rental status updated successfully!";
    } else {
        $messages['error'] = "Failed to update rental status!";
    }
}

// Delete rental
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_penyewaan'])) {
    $penyewaan_id = intval($_POST['penyewaan_id']);
    
    $query = "DELETE FROM penyewaan WHERE id=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $penyewaan_id);
    
    if ($stmt->execute()) {
        $messages['success'] = "Rental deleted successfully!";
    } else {
        $messages['error'] = "Failed to delete rental!";
    }
}

// Get all rentals data with payment information
$query = "SELECT p.*, l.nama_lapangan, u.nama, u.telepon, pb.status_pembayaran, pb.payment_type
          FROM penyewaan p
          JOIN lapangan l ON p.lapangan_id = l.id
          JOIN users u ON p.user_id = u.id
          LEFT JOIN pembayaran pb ON p.id = pb.penyewaan_id
          ORDER BY p.tanggal_sewa DESC, p.jam_mulai DESC";
$result = mysqli_query($conn, $query) or die("Query failed: " . mysqli_error($conn));

// Get statistics for dashboard
$stats_query = "SELECT 
                COUNT(*) as total_bookings,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) as cancelled,
                SUM(total_harga) as total_revenue
                FROM penyewaan";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Rental Management</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4e73df;
            --primary-dark: #224abe;
            --secondary-color: #f8f9fc;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --info-color: #36b9cc;
            --dark-color: #5a5c69;
        }
        
        body {
            background-color: var(--secondary-color);
            font-family: 'Poppins', sans-serif;
            color: var(--dark-color);
        }
        
        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            min-height: 100vh;
            color: white;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            position: fixed;
            width: 250px;
            z-index: 1;
        }
        
        .sidebar-brand {
            height: 4.375rem;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: 600;
            padding: 1.5rem 1rem;
            text-align: center;
            letter-spacing: 0.05rem;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .sidebar-brand-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
        }
        
        .sidebar-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            margin: 0 1rem 1rem;
        }
        
        .sidebar .nav-item {
            position: relative;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            margin: 0 0.5rem;
            border-radius: 0.35rem;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar .nav-link i {
            font-size: 0.85rem;
            margin-right: 0.25rem;
            width: 1.5rem;
            text-align: center;
        }
        
        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .topbar {
            height: 4.375rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            background-color: white;
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }
        
        /* Card Styles */
        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 600;
            padding: 1rem 1.35rem;
            border-radius: 0.35rem 0.35rem 0 0 !important;
        }
        
        /* Status Badges */
        .badge-pending {
            background-color: rgba(var(--warning-color), 0.1);
            color: var(--warning-color);
        }
        
        .badge-paid {
            background-color: rgba(var(--primary-color), 0.1);
            color: var(--primary-color);
        }
        
        .badge-completed {
            background-color: rgba(var(--success-color), 0.1);
            color: var(--success-color);
        }
        
        .badge-cancelled {
            background-color: rgba(var(--danger-color), 0.1);
            color: var(--danger-color);
        }
        
        /* Stats Cards */
        .stat-card {
            border-left: 0.25rem solid;
            border-radius: 0.35rem;
        }
        
        .stat-card-primary {
            border-left-color: var(--primary-color);
        }
        
        .stat-card-success {
            border-left-color: var(--success-color);
        }
        
        .stat-card-warning {
            border-left-color: var(--warning-color);
        }
        
        .stat-card-danger {
            border-left-color: var(--danger-color);
        }
        
        .stat-card .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .stat-card .stat-label {
            font-size: 0.875rem;
            color: var(--dark-color);
            text-transform: uppercase;
            font-weight: 600;
        }
        
        /* Action Buttons */
        .action-btn {
            min-width: 100px;
            margin: 0.25rem 0;
        }
        
        /* Customer Info Tooltip */
        .customer-info {
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .customer-info:hover {
            color: var(--primary-color);
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar Navigation -->
        <div class="sidebar">
            <div class="sidebar-brand">
                <i class="fas fa-futbol sidebar-brand-icon"></i>
                <span>RajawaliFutsal</span>
            </div>
            <div class="sidebar-divider"></div>
            
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="admin.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Rental Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pembayaran_admin.php">
                        <i class="fas fa-credit-card"></i>
                        <span>History Pembayaran</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="lapangan_admin.php">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>Management Lapangan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="users_admin.php">
                        <i class="fas fa-users"></i>
                        <span>User Management</span>
                    </a>
                </li>
                <li class="nav-item mt-3">
                    <a class="nav-link text-danger" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content w-100">
            <!-- Topbar -->
            <nav class="topbar mb-4">
                <div class="d-flex align-items-center">
                    <span class="me-3">Welcome, <?= htmlspecialchars($_SESSION['nama']) ?></span>
                    <button class="btn btn-outline-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </nav>
            
            <!-- Dashboard Statistics -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-primary h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="stat-label">Total Bookings</div>
                                    <div class="stat-value"><?= $stats['total_bookings'] ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-success h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="stat-label">Selesai</div>
                                    <div class="stat-value"><?= $stats['completed'] ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-warning h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="stat-label">Dibatalkan</div>
                                    <div class="stat-value"><?= $stats['cancelled'] ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card stat-card-danger h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="stat-label">Total Pendapatan</div>
                                    <div class="stat-value">Rp <?= number_format($stats['total_revenue'], 0, ',', '.') ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Display Messages -->
            <?php if (!empty($messages)): ?>
                <div class="alert alert-<?= isset($messages['success']) ? 'success' : 'danger' ?> alert-dismissible fade show">
                    <i class="fas fa-<?= isset($messages['success']) ? 'check' : 'exclamation' ?>-circle me-2"></i>
                    <?= $messages['success'] ?? $messages['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Rental Management Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-calendar-alt me-2"></i>Rental Management
                    </h6>
                    <div class="dropdown no-arrow">
                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="dropdownMenuLink">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-sync-alt me-2"></i>Refresh</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-file-export me-2"></i>Export</a></li>
                        </ul>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="rentalTable" class="table table-striped table-hover" width="100%" cellspacing="0">
                            <thead class="table-light">
                                <tr>
                                    <th>Customer</th>
                                    <th>Lapangan</th>
                                    <th>Tanggal</th>
                                    <th>Waktu</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Pembayaran</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>
                                        <span class="customer-info" data-bs-toggle="tooltip" 
                                              title="Phone: <?= htmlspecialchars($row['telepon']) ?>">
                                            <i class="fas fa-user me-2"></i><?= htmlspecialchars($row['nama']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($row['nama_lapangan']) ?></td>
                                    <td><?= date('d M Y', strtotime($row['tanggal_sewa'])) ?></td>
                                    <td><?= substr($row['jam_mulai'], 0, 5) ?> - <?= substr($row['jam_selesai'], 0, 5) ?></td>
                                    <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="badge badge-<?= 
                                            $row['status'] === 'pending' ? 'warning' : 
                                            ($row['status'] === 'dibayar' ? 'primary' : 
                                            ($row['status'] === 'selesai' ? 'success' : 'danger')) ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['status_pembayaran']): ?>
                                            <span class="badge <?= $row['status_pembayaran'] === 'settlement' ? 'bg-success' : 'bg-warning' ?>">
                                                <?= ucfirst($row['status_pembayaran']) ?>
                                                <?= $row['payment_type'] ? "({$row['payment_type']})" : '' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Belum dibayar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <!-- Status Update Form -->
                                            <form method="POST" class="mb-2">
                                                <input type="hidden" name="penyewaan_id" value="<?= $row['id'] ?>">
                                                <select name="status" class="form-select form-select-sm" 
                                                        onchange="this.form.submit()">
                                                    <option value="pending" <?= $row['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="dibayar" <?= $row['status'] === 'dibayar' ? 'selected' : '' ?>>DIbayar</option>
                                                    <option value="selesai" <?= $row['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                                    <option value="dibatalkan" <?= $row['status'] === 'dibatalkan' ? 'selected' : '' ?>>Batal</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                            
                                            <!-- Action Buttons -->
                                            <div class="d-flex">
                                                <a href="invoice.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info action-btn me-1">
                                                    <i class="fas fa-file-invoice"></i>
                                                </a>
                                                <form method="POST" class="ms-1">
                                                    <input type="hidden" name="penyewaan_id" value="<?= $row['id'] ?>">
                                                    <button type="submit" name="delete_penyewaan" class="btn btn-sm btn-danger action-btn"
                                                            onclick="return confirm('Are you sure you want to delete this rental?')">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#rentalTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
                },
                order: [[2, 'desc'], [3, 'asc']], // Sort by date then time
                dom: '<"top"lf>rt<"bottom"ip>',
                responsive: true
            });
            
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
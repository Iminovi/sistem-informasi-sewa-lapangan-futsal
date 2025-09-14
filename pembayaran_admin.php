<?php
require_once 'config.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$query = "SELECT p.*, l.nama_lapangan, pb.status_pembayaran, pb.payment_type, u.nama AS nama_pelanggan
          FROM penyewaan p
          JOIN lapangan l ON p.lapangan_id = l.id
          LEFT JOIN pembayaran pb ON p.id = pb.penyewaan_id
          JOIN users u ON p.user_id = u.id";

$tanggal_filter = '';
$bulan_filter = '';
$where_clause = '';
if (isset($_GET['tanggal']) && !empty($_GET['tanggal'])) {
    $tanggal_filter = $_GET['tanggal'];
    $where_clause = " WHERE p.tanggal_sewa = ?";
} elseif (isset($_GET['bulan']) && !empty($_GET['bulan'])) {
    $bulan_filter = $_GET['bulan'];
    $where_clause = " WHERE DATE_FORMAT(p.tanggal_sewa, '%Y-%m') = ?";
}

$query .= $where_clause . " ORDER BY p.tanggal_sewa DESC, p.jam_mulai DESC";
$stmt = $conn->prepare($query);
if ($tanggal_filter) {
    $stmt->bind_param("s", $tanggal_filter);
} elseif ($bulan_filter) {
    $stmt->bind_param("s", $bulan_filter);
}
$stmt->execute();
$result = $stmt->get_result();

$total_pendapatan = 0;
if ($bulan_filter) {
    $query_total = "SELECT SUM(p.total_harga) AS total 
                    FROM penyewaan p
                    LEFT JOIN pembayaran pb ON p.id = pb.penyewaan_id
                    WHERE DATE_FORMAT(p.tanggal_sewa, '%Y-%m') = ? 
                    AND pb.status_pembayaran = 'settlement'";
    $stmt_total = $conn->prepare($query_total);
    $stmt_total->bind_param("s", $bulan_filter);
    $stmt_total->execute();
    $total_pendapatan = $stmt_total->get_result()->fetch_assoc()['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembayaran - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --primary: #4e73df;
            --success: #1cc88a;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --light: #f8f9fc;
            --dark: #5a5c69;
        }
        body {
            background-color: var(--light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-header {
            background: white;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            padding: 1rem;
            border-radius: 0.35rem;
            margin-bottom: 1.5rem;
        }
        .filter-card {
            background: white;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .table-card {
            background: white;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            padding: 1.25rem;
        }
        .badge-paid {
            background-color: rgba(28, 200, 138, 0.1);
            color: var(--success);
        }
        .badge-pending {
            background-color: rgba(246, 194, 62, 0.1);
            color: var(--warning);
        }
        .badge-unpaid {
            background-color: rgba(231, 74, 59, 0.1);
            color: var(--danger);
        }
        .revenue-summary {
            background: linear-gradient(to right, rgba(78, 115, 223, 0.1), rgba(28, 200, 138, 0.1));
            border-left: 4px solid var(--success);
            padding: 1rem;
            border-radius: 0.35rem;
            margin-bottom: 1.5rem;
        }
        @media print {
            body * { visibility: hidden; }
            .print-area, .print-area * { visibility: visible; }
            .print-area { 
                position: absolute; 
                left: 0; 
                top: 0; 
                width: 100%; 
                background: white;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Header Section -->
        <div class="admin-header no-print">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0 text-primary">
                        <i class="fas fa-credit-card me-2"></i>Riwayat Pembayaran
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="admin.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Riwayat Pembayaran</li>
                        </ol>
                    </nav>
                </div>
                <button onclick="window.print()" class="btn btn-success">
                    <i class="fas fa-print me-2"></i>Cetak Laporan
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-card no-print">
            <h5 class="mb-3 text-dark">
                <i class="fas fa-filter me-2"></i>Filter Data
            </h5>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <form id="searchTanggal" method="GET" class="mb-3">
                        <label class="form-label">Filter Berdasarkan Tanggal:</label>
                        <div class="input-group">
                            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal_filter) ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Cari
                            </button>
                            <?php if ($tanggal_filter): ?>
                            <a href="pembayaran_admin.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Reset
                            </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <div class="col-md-6 mb-3">
                    <form id="searchBulan" method="GET" class="mb-3">
                        <label class="form-label">Filter Berdasarkan Bulan:</label>
                        <div class="input-group">
                            <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan_filter) ?>">
                            <button type="submit" class="btn btn-info text-white">
                                <i class="fas fa-search me-2"></i>Cari
                            </button>
                            <?php if ($bulan_filter): ?>
                            <a href="pembayaran_admin.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Reset
                            </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Revenue Summary -->
        <?php if ($bulan_filter): ?>
        <div class="revenue-summary no-print">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1">Total Pendapatan Bulan <?= date('F Y', strtotime($bulan_filter.'-01')) ?></h5>
                    <p class="mb-0 text-muted">Hanya menampilkan pembayaran yang sudah diselesaikan</p>
                </div>
                <h3 class="text-success mb-0">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></h3>
            </div>
        </div>
        <?php endif; ?>

        <!-- Payment History Table -->
        <div class="table-card print-area">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0 text-dark">
                    <i class="fas fa-list me-2"></i>Daftar Pembayaran
                    <?php if ($tanggal_filter): ?>
                        <small class="text-muted">- <?= date('d F Y', strtotime($tanggal_filter)) ?></small>
                    <?php elseif ($bulan_filter): ?>
                        <small class="text-muted">- <?= date('F Y', strtotime($bulan_filter.'-01')) ?></small>
                    <?php endif; ?>
                </h5>
                <div class="text-muted">
                    <?= $result->num_rows ?> Data Ditemukan
                </div>
            </div>
            
            <div class="table-responsive">
                <table id="paymentTable" class="table table-striped table-hover" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Pelanggan</th>
                            <th>Lapangan</th>
                            <th>Tanggal</th>
                            <th>Jam</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Metode</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                            <td><?= htmlspecialchars($row['nama_lapangan']) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_sewa'])) ?></td>
                            <td><?= substr($row['jam_mulai'], 0, 5) ?>-<?= substr($row['jam_selesai'], 0, 5) ?></td>
                            <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                            <td>
                                <?php if ($row['status_pembayaran'] === 'settlement'): ?>
                                    <span class="badge badge-paid rounded-pill">
                                        <i class="fas fa-check-circle me-1"></i> Dibayar
                                    </span>
                                <?php elseif ($row['status_pembayaran'] === 'pending'): ?>
                                    <span class="badge badge-pending rounded-pill">
                                        <i class="fas fa-clock me-1"></i> Menunggu
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-unpaid rounded-pill">
                                        <i class="fas fa-times-circle me-1"></i> Belum Dibayar
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['payment_type'] ?: '-') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <?php if ($bulan_filter && $result->num_rows > 0): ?>
                    <tfoot class="table-active">
                        <tr>
                            <td colspan="4" class="text-end"><strong>Total Pendapatan:</strong></td>
                            <td colspan="3"><strong>Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></strong></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#paymentTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
                },
                dom: '<"top"f>rt<"bottom"lip><"clear">',
                pageLength: 25
            });
        });
    </script>
</body>
</html>
<?php
/**
 * =====================================================
 *           ADMIN FIELD MANAGEMENT DASHBOARD
 * =====================================================
 * @file       : lapangan_admin.php
 * @author     : [Your Name]
 * @version    : 3.0
 * @last_update: [DD-MM-YYYY]
 * @description: Modern admin interface for sports field management
 * =====================================================
 */

require_once 'config.php';

// Redirect non-admin users
if (!is_admin()) {
    header("Location: login.php");
    exit;
}

// ==================== FILE UPLOAD HANDLING ====================
function handleFileUpload($field_name, $lapangan_id, $conn) {
    $target_dir = "assets/uploads/";
    $file_name = basename($_FILES[$field_name]['name']);
    $target_file = $target_dir . $file_name;
    $upload_ok = 1;
    $image_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Check if image file is actual image
    $check = getimagesize($_FILES[$field_name]['tmp_name']);
    if($check === false) {
        return "File is not an image.";
    }
    
    // Check file size (max 2MB)
    if ($_FILES[$field_name]['size'] > 2000000) {
        return "File is too large (max 2MB).";
    }
    
    // Allow certain file formats
    if(!in_array($image_type, ['jpg', 'jpeg', 'png', 'gif'])) {
        return "Only JPG, JPEG, PNG & GIF files are allowed.";
    }
    
    // Try to upload file
    if (move_uploaded_file($_FILES[$field_name]['tmp_name'], $target_file)) {
        $query = "UPDATE lapangan SET gambar=? WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $file_name, $lapangan_id);
        $stmt->execute();
        return true;
    } else {
        return "Error uploading file.";
    }
}

// Handle form submissions
$messages = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lapangan_id = $_POST['lapangan_id'] ?? null;
    
    if (isset($_POST['upload_gambar']) || isset($_POST['update_gambar'])) {
        $result = handleFileUpload('gambar', $lapangan_id, $conn);
        if ($result === true) {
            $messages['success'] = isset($_POST['upload_gambar']) ? 
                "Gambar berhasil diunggah!" : "Gambar berhasil diperbarui!";
        } else {
            $messages['error'] = $result;
        }
    }
    elseif (isset($_POST['update_deskripsi'])) {
        $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
        $query = "UPDATE lapangan SET deskripsi=? WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $deskripsi, $lapangan_id);
        if ($stmt->execute()) {
            $messages['success'] = "Deskripsi berhasil diperbarui!";
        } else {
            $messages['error'] = "Gagal memperbarui deskripsi!";
        }
    }
    elseif (isset($_POST['hapus_lapangan'])) {
        $query = "DELETE FROM lapangan WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $lapangan_id);
        if ($stmt->execute()) {
            $messages['success'] = "Lapangan berhasil dihapus!";
        } else {
            $messages['error'] = "Gagal menghapus lapangan!";
        }
    }
}

// Get all fields data
$query = "SELECT * FROM lapangan ORDER BY nama_lapangan ASC";
$result = mysqli_query($conn, $query) or die("Query failed: " . mysqli_error($conn));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Lapangan | Admin Dashboard</title>
    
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
            --primary-color: #4361ee;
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
        }
        
        .sidebar-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            margin: 0 1rem 1rem;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            margin: 0 0.5rem;
            border-radius: 0.35rem;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        /* Card Styles */
        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 600;
            padding: 1rem 1.35rem;
            border-radius: 0.5rem 0.5rem 0 0 !important;
        }
        
        /* Field Image Styles */
        .field-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 0.25rem;
            transition: transform 0.3s;
            cursor: pointer;
        }
        
        .field-image:hover {
            transform: scale(1.03);
        }
        
        /* Status Badges */
        .badge-available {
            background-color: rgba(var(--success-color), 0.1);
            color: var(--success-color);
        }
        
        .badge-unavailable {
            background-color: rgba(var(--danger-color), 0.1);
            color: var(--danger-color);
        }
        
        /* Action Buttons */
        .btn-action {
            padding: 0.5rem;
            margin: 0.25rem 0;
            width: 100%;
            font-size: 0.85rem;
        }
        
        /* Description Textarea */
        .description-textarea {
            min-height: 100px;
            resize: vertical;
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
            
            .field-image {
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar Navigation -->
        <div class="sidebar">
            <div class="sidebar-brand">
                <i class="fas fa-futbol me-2"></i>Rajawali Futsal
            </div>
            <div class="sidebar-divider"></div>
            
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="admin.php">
                        <i class="fas fa-calendar-alt me-2"></i>Booking Management
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pembayaran_admin.php">
                        <i class="fas fa-credit-card me-2"></i>History Pembayaran
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="lapangan_admin.php">
                        <i class="fas fa-map-marked-alt me-2"></i>Management Lapangan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="tambah_lapangan.php">
                        <i class="fas fa-plus-circle me-2"></i>Tambah Lapangan Baru
                    </a>
                </li>
                <li class="nav-item mt-3">
                    <a class="nav-link text-danger" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content w-100">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0 text-gray-800">
                    <i class="fas fa-map-marked-alt text-primary me-2"></i>Management Lapangan
                </h1>
                <a href="tambah_lapangan.php" class="btn btn-success">
                    <i class="fas fa-plus me-2"></i>Tambah Lapangan Baru
                </a>
            </div>
            
            <!-- Display Messages -->
            <?php if (!empty($messages)): ?>
                <div class="alert alert-<?= isset($messages['success']) ? 'success' : 'danger' ?> alert-dismissible fade show">
                    <i class="fas fa-<?= isset($messages['success']) ? 'check' : 'exclamation' ?>-circle me-2"></i>
                    <?= $messages['success'] ?? $messages['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Image Upload Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-image me-2"></i>Upload Gambar Lapangan
                    </h6>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data" class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Pilih Lapangan</label>
                            <select name="lapangan_id" class="form-select" required>
                                <option value="">-- Pilih Lapangan --</option>
                                <?php while ($lap = mysqli_fetch_assoc($result)): ?>
                                    <option value="<?= $lap['id'] ?>">
                                        <?= htmlspecialchars($lap['nama_lapangan']) ?>
                                    </option>
                                <?php endwhile; mysqli_data_seek($result, 0); ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">File (max 2MB)</label>
                            <input type="file" name="gambar" class="form-control" accept="image/*" required>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" name="upload_gambar" class="btn btn-primary w-100">
                                <i class="fas fa-upload me-2"></i>Upload
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Fields List Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>List Lapangan
                    </h6>
                    <div class="dropdown no-arrow">
                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="dropdownMenuLink">
                            <li><a class="dropdown-item" href="#" onclick="window.print()">
                                <i class="fas fa-print me-2"></i>Print
                            </a></li>
                            <li><a class="dropdown-item" href="tambah_lapangan.php">
                                <i class="fas fa-plus me-2"></i>Tambah Baru
                            </a></li>
                        </ul>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="fieldsTable" class="table table-striped table-hover" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Lapangan</th>
                                    <th>Deskripsi</th>
                                    <th>Harga/Perjam</th>
                                    <th>Status</th>
                                    <th>Gambar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nama_lapangan']) ?></td>
                                    <td><?= nl2br(htmlspecialchars($row['deskripsi'])) ?></td>
                                    <td>Rp <?= number_format($row['harga_per_jam'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="badge badge-<?= $row['status'] === 'Tersedia' ? 'available' : 'unavailable' ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['gambar']): ?>
                                            <img src="assets/uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                                 class="field-image"
                                                 data-bs-toggle="modal" 
                                                 data-bs-target="#imageModal"
                                                 data-img-src="assets/uploads/<?= htmlspecialchars($row['gambar']) ?>"
                                                 alt="<?= htmlspecialchars($row['nama_lapangan']) ?>">
                                        <?php else: ?>
                                            <span class="text-muted">No image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <!-- Update Description Form -->
                                            <form method="post" class="mb-2">
                                                <input type="hidden" name="lapangan_id" value="<?= $row['id'] ?>">
                                                <textarea name="deskripsi" class="form-control description-textarea mb-2" 
                                                          required><?= htmlspecialchars($row['deskripsi']) ?></textarea>
                                                <button type="submit" name="update_deskripsi" class="btn btn-sm btn-primary btn-action">
                                                    <i class="fas fa-edit me-1"></i>Update Deskripsi
                                                </button>
                                            </form>
                                            
                                            <!-- Update Image Form -->
                                            <form method="post" enctype="multipart/form-data" class="mb-2">
                                                <input type="hidden" name="lapangan_id" value="<?= $row['id'] ?>">
                                                <input type="file" name="gambar" class="form-control mb-2" accept="image/*" required>
                                                <button type="submit" name="update_gambar" class="btn btn-sm btn-warning btn-action">
                                                    <i class="fas fa-image me-1"></i>Update Gambar
                                                </button>
                                            </form>
                                            
                                            <!-- Delete Form -->
                                            <form method="post" onsubmit="return confirm('Are you sure you want to delete this field?');">
                                                <input type="hidden" name="lapangan_id" value="<?= $row['id'] ?>">
                                                <button type="submit" name="hapus_lapangan" class="btn btn-sm btn-danger btn-action">
                                                    <i class="fas fa-trash-alt me-1"></i>Hapus
                                                </button>
                                            </form>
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

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Preview gambar lapangan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img id="modalImage" src="" class="img-fluid" alt="Field Image Preview">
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
            $('#fieldsTable').DataTable({
                responsive: true,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
                }
            });
        });
        
        // Initialize image modal
        var imageModal = document.getElementById('imageModal');
        if (imageModal) {
            imageModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var imgSrc = button.getAttribute('data-img-src');
                var modalImage = imageModal.querySelector('#modalImage');
                modalImage.src = imgSrc;
            });
        }
    </script>
</body>
</html>
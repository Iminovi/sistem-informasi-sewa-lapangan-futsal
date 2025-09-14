<?php
require_once 'config.php';

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

// Get user data
$user_id = $_SESSION['id'];
$query = "SELECT nama, email, telepon, created_at FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found.");
}

// Process profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $telepon = trim($_POST['telepon']);
    $password = trim($_POST['password']);

    // Input validation
    if (empty($nama) || empty($email)) {
        $error = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // If password is provided, hash the new password
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET nama = ?, email = ?, telepon = ?, password = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssssi", $nama, $email, $telepon, $hashed_password, $user_id);
        } else {
            $query = "UPDATE users SET nama = ?, email = ?, telepon = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("sssi", $nama, $email, $telepon, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION['nama'] = $nama; // Update session
            $success = "Profile updated successfully!";
        } else {
            $error = "Failed to update profile: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | SportsVenue</title>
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
        
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header Styles */
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .profile-header h2 {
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
        
        /* Profile Card */
        .profile-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(58, 59, 69, 0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .profile-card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: white;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: var(--primary-color);
            border: 3px solid white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .profile-email {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .profile-member-since {
            font-size: 0.8rem;
            margin-top: 10px;
            opacity: 0.8;
        }
        
        /* Form Styles */
        .profile-form {
            padding: 30px;
            background: white;
        }
        
        .form-section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(67, 97, 238, 0.1);
        }
        
        .form-label {
            font-weight: 500;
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
        
        .btn-save {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 12px 30px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 50px;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
            margin-top: 20px;
        }
        
        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.4);
            color: white;
        }
        
        /* Alert Styles */
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 25px;
        }
        
        .alert-success {
            background-color: rgba(76, 201, 240, 0.1);
            border: 1px solid rgba(76, 201, 240, 0.2);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(230, 57, 70, 0.1);
            border: 1px solid rgba(230, 57, 70, 0.2);
            color: var(--danger-color);
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .profile-header {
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
            
            .profile-form {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-header">
            <h2><i class="fas fa-user-circle me-2"></i>My Profile</h2>
            <div class="nav-actions">
                <a href="home.php" class="btn btn-outline-primary">
                    <i class="fas fa-home me-2"></i> Home
                </a>
                <a href="logout.php" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="profile-card">
            <div class="profile-card-header">
                <div class="profile-avatar">
                    <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                </div>
                <div class="profile-name"><?= htmlspecialchars($user['nama']) ?></div>
                <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
                <div class="profile-member-since">
                    Member Sejak <?= date('F Y', strtotime($user['created_at'])) ?>
                </div>
            </div>
            
            <div class="profile-form">
                <h5 class="form-section-title"><i class="fas fa-user-edit me-2"></i>Informasi Profil</h5>
                
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label for="nama" class="form-label">Nama</label>
                            <input type="text" name="nama" id="nama" class="form-control" 
                                   value="<?= htmlspecialchars($user['nama']) ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <label for="email" class="form-label">Email </label>
                            <input type="email" name="email" id="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label for="telepon" class="form-label">Nomor Telepon</label>
                            <input type="text" name="telepon" id="telepon" class="form-control" 
                                   value="<?= htmlspecialchars($user['telepon'] ?? '') ?>">
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <label for="password" class="form-label">Password Baru (KOsongkan jika tidak diperbarui)</label>
                            <input type="password" name="password" id="password" class="form-control" 
                                   placeholder="Enter new password">
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-save">
                            <i class="fas fa-save me-2"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password strength indicator (optional enhancement)
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthIndicator = document.getElementById('password-strength');
            
            if (password.length > 0) {
                // Simple strength check - you can enhance this
                let strength = 'Weak';
                let strengthClass = 'text-danger';
                
                if (password.length >= 8) {
                    strength = 'Medium';
                    strengthClass = 'text-warning';
                }
                if (password.length >= 12) {
                    strength = 'Strong';
                    strengthClass = 'text-success';
                }
                
                if (!strengthIndicator) {
                    const indicator = document.createElement('small');
                    indicator.id = 'password-strength';
                    indicator.className = strengthClass + ' mt-1 d-block';
                    indicator.textContent = 'Strength: ' + strength;
                    this.parentNode.appendChild(indicator);
                } else {
                    strengthIndicator.className = strengthClass + ' mt-1 d-block';
                    strengthIndicator.textContent = 'Strength: ' + strength;
                }
            } else if (strengthIndicator) {
                strengthIndicator.remove();
            }
        });
    </script>
</body>
</html>
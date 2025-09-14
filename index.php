<?php

require_once 'config.php';


if (isset($_SESSION['id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: penyewaan.php");
    }
    exit;
}

// Ambil data lapangan dari database
$query_lapangan = "SELECT * FROM lapangan WHERE status='tersedia'";
$result_lapangan = mysqli_query($conn, $query_lapangan);

if (!$result_lapangan) {
    die("Query gagal: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Selamat Datang - Futsal Booking</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .header {
            text-align: center;
            padding: 50px;
            background-color: #007BFF;
            color: white;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            margin: 10px;
            background-color: #fff;
            color: #007BFF;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .button:hover {
            background-color: #e0e0e0;
        }
        .lapangan-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
        }
        .lapangan-card {
            background: white;
            width: 300px;
            margin: 15px;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        .lapangan-card img {
            max-width: 100%;
            height: auto;
            border-radius: 5px;
        }
        .lapangan-card h3 {
            color: #333;
            margin: 10px 0;
        }
        .lapangan-card p {
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Selamat Datang di rajawali futsal</h1>
        <p>Tempat terbaik untuk menyewa lapangan futsal dengan fasilitas modern dan harga terjangkau.</p>
        <a href="login.php" class="button">Login</a>
        <!-- Jika ada halaman registrasi, uncomment baris berikut -->
        <!-- <a href="register.php" class="button">Registrasi</a> -->
    </div>

    <div class="lapangan-container">
        <?php while ($lapangan = mysqli_fetch_assoc($result_lapangan)): ?>
        <div class="lapangan-card">
            <?php if ($lapangan['gambar']): ?>
                <img src="assets/uploads/<?php echo $lapangan['gambar']; ?>" alt="<?php echo $lapangan['nama_lapangan']; ?>">
            <?php else: ?>
                <img src="assets/default-lapangan.jpg" alt="Default Lapangan">
            <?php endif; ?>
            <h3><?php echo $lapangan['nama_lapangan']; ?></h3>
            <p><?php echo $lapangan['deskripsi']; ?></p>
            <p>Harga: Rp <?php echo number_format($lapangan['harga_per_jam'], 0, ',', '.'); ?>/jam</p>
        </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
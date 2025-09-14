<?php
session_start();

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'debe';

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Konfigurasi Midtrans
require_once 'vendor/autoload.php';
\Midtrans\Config::$serverKey = 'SB-Mid-server-dYfDKx8eCCuWK3mZIk8dpe2x';
\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;

function is_logged_in() {
    return isset($_SESSION['id']);
}

function is_admin() {
    return is_logged_in() && $_SESSION['role'] == 'admin';
}
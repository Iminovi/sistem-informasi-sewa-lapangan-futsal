<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lapangan_id = intval($_POST['lapangan_id']);
    $tanggal_sewa = $_POST['tanggal_sewa'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai'];

    $query = "SELECT COUNT(*) FROM penyewaan 
              WHERE lapangan_id = ? AND tanggal_sewa = ? 
              AND ((jam_mulai <= ? AND jam_selesai > ?) OR (jam_mulai < ? AND jam_selesai >= ?))";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("isssss", $lapangan_id, $tanggal_sewa, $jam_mulai, $jam_mulai, $jam_selesai, $jam_selesai);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_row()[0];

    echo $count > 0 ? 'booked' : 'available';
}
?>
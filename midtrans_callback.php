<?php
require_once 'config.php';

$json = file_get_contents('php://input');
$notification = json_decode($json, true);

$order_id = $notification['order_id'];
$status = $notification['transaction_status'];
$transaction_id = $notification['transaction_id'];
$payment_type = $notification['payment_type'];

$query = "UPDATE pembayaran SET 
          status_pembayaran='$status', 
          midtrans_transaction_id='$transaction_id', 
          payment_type='$payment_type' 
          WHERE order_id='$order_id'";
mysqli_query($conn, $query);

$penyewaan_id = explode('-', $order_id)[1];
if ($status == 'settlement') {
    $query = "UPDATE penyewaan SET status='dibayar' WHERE id='$penyewaan_id'";
    mysqli_query($conn, $query);
}
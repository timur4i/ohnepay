<?php
session_start();
if (!isset($_SESSION['IsAdmin']) || !$_SESSION['IsAdmin']) {
    header('Location: ../pages/dashboard/transfer.php?msg=Unauthorized');
    exit;
}
if (!isset($_POST['submit'])) {
    header('Location: ../pages/dashboard/transfer.php');
    exit;
}

require('../configs/db.php');

$receiver_accNo = intval($_POST['receiver_accNo']);
$amount = floatval($_POST['amount']);

if ($amount <= 0) {
    header('Location: ../pages/dashboard/transfer.php?msg=Invalid amount');
    exit;
}

// Check if account exists in balance table
$chk = mysqli_query($conn, "SELECT Balance FROM balance WHERE AccNo = '$receiver_accNo'");
if (mysqli_num_rows($chk) == 0) {
    header('Location: ../pages/dashboard/transfer.php?msg=Account not found');
    exit;
}

$current_balance = mysqli_fetch_assoc($chk)['Balance'];
$new_balance = $current_balance + $amount;

mysqli_query($conn, "UPDATE balance SET Balance = '$new_balance' WHERE AccNo = '$receiver_accNo'");

// Log as transaction (admin sender = 999)
mysqli_query($conn, "INSERT INTO transactions (Sender, Receiver, Amount, Remarks, SenBalance, RecBalance) 
    VALUES ('999', '$receiver_accNo', '$amount', 'Admin Top-Up', '0', '$new_balance')");

header('Location: ../pages/dashboard/transfer.php?msg=Balance topped up successfully');
exit;

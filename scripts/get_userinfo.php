<?php
$accNo  = $_SESSION['AccNo'];
$sql    = "SELECT * FROM userinfo WHERE AccNo = '$accNo'";
$result = mysqli_query($conn, $sql);
$data   = mysqli_fetch_assoc($result);

if ($data) {
    $name    = $data['Name'];
    $fName   = explode(' ', $name)[0];
    $address = $data['Address'];
    $email   = $data['Email'];
} else {
    $name    = $_SESSION['AdminName']  ?? 'Admin';
    $fName   = explode(' ', $name)[0];
    $address = '';
    $email   = $_SESSION['AdminEmail'] ?? '';
}


<?php
if (!isset($_POST['submit'])) {
   header('Location: ../pages/login.php');
   exit;
}

require('../configs/db.php');

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Pass` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_unique` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$chk_admin = mysqli_query($conn, "SELECT id FROM admins WHERE Email = 'bekmurod04@gmail.com'");
if (mysqli_num_rows($chk_admin) == 0) {
    $admin_hash = password_hash('Chikko23112000', PASSWORD_DEFAULT);
    mysqli_query($conn, "INSERT INTO admins (Name, Email, Pass) VALUES ('Bekmurod Esanov', 'bekmurod04@gmail.com', '$admin_hash')");
}

$email    = $_POST['email'];
$password = $_POST['password'];


$admin_sql = "SELECT * FROM admins WHERE Email = '" . mysqli_real_escape_string($conn, $email) . "'";
$admin_res = mysqli_query($conn, $admin_sql);
$admin_data = mysqli_fetch_assoc($admin_res);

if ($admin_data && password_verify($password, $admin_data['Pass'])) {
    session_start();
    $_SESSION['IsAdmin'] = true;
    $_SESSION['AdminName'] = $admin_data['Name'];
    $_SESSION['AdminEmail'] = $admin_data['Email'];
    $_SESSION['AccNo'] = 999;
    header('Location: ../pages/dashboard/index.php');
    exit;
}


$sql = "SELECT u.AccNo, c.Pass FROM userinfo u 
        JOIN credentials c ON u.AccNo = c.AccNo 
        WHERE u.Email = '" . mysqli_real_escape_string($conn, $email) . "'";
$result = mysqli_query($conn, $sql);

if (!$result) {
   header('Location: ../pages/login.php?msg=Cannot connect to database');
   exit;
}

$data = mysqli_fetch_assoc($result);

if ($data && password_verify($password, $data['Pass'])) {
   session_start();
   $_SESSION['AccNo'] = $data['AccNo'];
   $_SESSION['IsAdmin'] = false;
   header('Location: ../pages/dashboard/index.php');
   exit;
} else {
   header('Location: ../pages/login.php?msg=Invalid Credentials');
   exit;
}

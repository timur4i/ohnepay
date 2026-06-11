<?php
require('../configs/db.php');

$sql_create = "CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Pass` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_unique` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

mysqli_query($conn, $sql_create);

$hashed = password_hash('Chikko23112000', PASSWORD_DEFAULT);
$email  = 'bekmurod04@gmail.com';
$name   = 'Bekmurod Esanov';

mysqli_query($conn, "DELETE FROM admins WHERE Email = '$email'");
mysqli_query($conn, "INSERT INTO admins (Name, Email, Pass) VALUES ('$name', '$email', '$hashed')");

echo "<h2 style='color:green;font-family:sans-serif;'>✅ Admin account created successfully!</h2>";
echo "<p style='font-family:sans-serif;'>Email: $email<br>Password: Chikko23112000</p>";
echo "<p style='color:red;font-family:sans-serif;'><strong>⚠️ DELETE this file now for security!</strong></p>";
?>

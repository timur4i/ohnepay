<?php
// Auto-create admins table + default admin if not present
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

// Таблица карт пользователей (для отображения у пользователя и админа)
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `OwnerAccNo` int(11) NOT NULL,
  `CardNumber` varchar(16) NOT NULL,
  `ExpMonth` int(11) NOT NULL,
  `ExpYear` int(11) NOT NULL,
  `CVV` varchar(4) NOT NULL,
  `Balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_cardnum` (`CardNumber`),
  KEY `owner_idx` (`OwnerAccNo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// Таблица обращений в поддержку (видна администратору на странице пополнения)
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `support_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `AccNo` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Subject` varchar(150) NOT NULL,
  `Message` text NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$isAdmin = isset($_SESSION['IsAdmin']) && $_SESSION['IsAdmin'] === true;

// For admin, set fake userinfo variables so pages don't break
if ($isAdmin) {
    $accNo   = 999;
    $name    = $_SESSION['AdminName'] ?? 'Bekmurod Esanov';
    $fName   = explode(' ', $name)[0];
    $address = '';
    $email   = $_SESSION['AdminEmail'] ?? 'bekmurod04@gmail.com';
}
?>

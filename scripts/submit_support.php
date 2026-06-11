<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../pages/login.php?msg=Пожалуйста, войдите в систему');
    exit;
}

require('../configs/db.php');

// На случай прямого обращения — гарантируем наличие таблицы
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `support_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `AccNo` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Subject` varchar(150) NOT NULL,
  `Message` text NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$accNo   = $_SESSION['AccNo'];
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($message === '') {
    header('Location: ../pages/dashboard/index.php?msg=Введите сообщение');
    exit;
}

// Имя пользователя
$uname = '#' . $accNo;
$nameRes = mysqli_query($conn, "SELECT Name FROM userinfo WHERE AccNo = '$accNo'");
if ($nameRes && $nm = mysqli_fetch_assoc($nameRes)) {
    $uname = $nm['Name'];
}

$subjectE = mysqli_real_escape_string($conn, $subject !== '' ? $subject : 'Без темы');
$messageE = mysqli_real_escape_string($conn, $message);
$unameE   = mysqli_real_escape_string($conn, $uname);

mysqli_query($conn, "INSERT INTO support_messages (AccNo, Name, Subject, Message)
                     VALUES ('$accNo', '$unameE', '$subjectE', '$messageE')");

header('Location: ../pages/dashboard/index.php?msg=Обращение отправлено в поддержку');
exit;

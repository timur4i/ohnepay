<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../pages/login.php?msg=Please login to continue');
    exit;
}
if (!isset($_POST['pay_service'])) {
    header('Location: ../pages/dashboard/transfer.php');
    exit;
}

require('../configs/db.php');

$accNo      = $_SESSION['AccNo'];
$code       = (int)($_POST['service_code'] ?? 0);
$title      = $_POST['service_title'] ?? '';
$provider   = $_POST['provider'] ?? '';
$identifier = $_POST['identifier'] ?? '';
$amount     = (float)($_POST['amount'] ?? 0);

// Разрешённые категории услуг
$allowed = [
    8001 => 'Связь',
    8002 => 'Рестораны',
    8003 => 'Такси Яндекс',
    8004 => 'Образование',
    8005 => 'Интернет',
    8006 => 'Электроэнергия',
    8007 => 'Газ',
    8008 => 'Вода',
    8009 => 'ТВ и онлайн-кино',
    8010 => 'Госуслуги и штрафы',
    8011 => 'Погашение кредита',
    8012 => 'Игры и сервисы',
    8013 => 'Благотворительность',
    8014 => 'Парковка',
];

if (!isset($allowed[$code])) {
    header('Location: ../pages/dashboard/transfer.php?msg=Неверная услуга');
    exit;
}
if ($amount <= 0) {
    header('Location: ../pages/dashboard/transfer.php?msg=Введите сумму');
    exit;
}

// Проверка баланса (оплата с основного счёта)
$bal_res = mysqli_query($conn, "SELECT Balance FROM balance WHERE AccNo = '$accNo'");
$bal_row = mysqli_fetch_assoc($bal_res);
$balance = $bal_row ? (float)$bal_row['Balance'] : 0;

if ($balance < $amount) {
    header('Location: ../pages/dashboard/transfer.php?msg=Недостаточно средств');
    exit;
}

$newBalance = $balance - $amount;
mysqli_query($conn, "UPDATE balance SET Balance = '$newBalance' WHERE AccNo = '$accNo'");

// Описание платежа
$desc = trim($title . ' — ' . $provider . ($identifier !== '' ? ' (' . $identifier . ')' : ''));
$desc = mysqli_real_escape_string($conn, $desc);

// Логируем как транзакцию (получатель = код услуги, для фильтра «оплата по сервисам»)
mysqli_query($conn, "INSERT INTO transactions (Sender, Receiver, Amount, Remarks, SenBalance, RecBalance)
    VALUES ('$accNo', '$code', '$amount', '$desc', '$newBalance', '0')");

header('Location: ../pages/dashboard/transfer.php?msg=Оплата услуги выполнена');
exit;

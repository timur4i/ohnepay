<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../pages/login.php?msg=Please login to continue');
    exit;
}

require('../configs/db.php');
require('../pages/dashboard/admin_check.php');

if ($isAdmin) {
    header('Location: ../pages/dashboard/transactions.php');
    exit;
}

$accNo = $_SESSION['AccNo'];

$sql  = "SELECT * FROM userinfo WHERE AccNo = '$accNo'";
$res  = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($res);
$name  = $data['Name'];
$email = $data['Email'];

$chk  = "SELECT * FROM transactions WHERE Sender = '$accNo' OR Receiver = '$accNo' ORDER BY DateTime DESC";
$trns = mysqli_fetch_all(mysqli_query($conn, $chk), MYSQLI_ASSOC);

ob_start();
include('../configs/statement_template_user.php');
$html = ob_get_clean();

require_once('../vendor/autoload.php');
$dompdf = new Dompdf\Dompdf();
$options = $dompdf->getOptions();
$options->setDefaultFont('DejaVu Sans');
$options->setIsRemoteEnabled(false);
$dompdf->setOptions($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$filename = 'statement-' . $accNo . '-' . date('Ymd') . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit(0);

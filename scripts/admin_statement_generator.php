<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../pages/login.php?msg=Please login to continue');
    exit;
}

require('../configs/db.php');
require('../pages/dashboard/admin_check.php');

if (!$isAdmin) {
    header('Location: ../pages/dashboard/transactions.php');
    exit;
}

$adminName  = $_SESSION['AdminName']  ?? 'Administrator';
$adminEmail = $_SESSION['AdminEmail'] ?? '';

$sql_all = "SELECT t.*,
                   COALESCE(u1.Name, 'Admin') as SenderName,
                   COALESCE(u2.Name, 'Admin') as ReceiverName
            FROM transactions t
            LEFT JOIN userinfo u1 ON t.Sender  = u1.AccNo
            LEFT JOIN userinfo u2 ON t.Receiver = u2.AccNo
            ORDER BY t.DateTime DESC";
$res    = mysqli_query($conn, $sql_all);
$allTrns = mysqli_fetch_all($res, MYSQLI_ASSOC);


ob_start();
include('../configs/statement_template_admin.php');
$html = ob_get_clean();

require_once('../vendor/autoload.php');
$dompdf = new Dompdf\Dompdf();
$options = $dompdf->getOptions();
$options->setDefaultFont('DejaVu Sans');
$options->setIsRemoteEnabled(false);
$dompdf->setOptions($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$filename = 'admin-full-report-' . date('Ymd-His') . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit(0);

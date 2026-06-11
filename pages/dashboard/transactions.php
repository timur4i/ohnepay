<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../login.php?msg=Пожалуйста, войдите в систему');
    exit;
}
require('../../configs/db.php');
require('pp_check.php');
require('admin_check.php');
require('../../scripts/get_userinfo.php');

if ($isAdmin) {
    $sql_all = "SELECT t.*,
                       COALESCE(u1.Name, 'Admin') as SenderName,
                       COALESCE(u2.Name, 'Admin') as ReceiverName
                FROM transactions t
                LEFT JOIN userinfo u1 ON t.Sender = u1.AccNo
                LEFT JOIN userinfo u2 ON t.Receiver = u2.AccNo
                ORDER BY t.DateTime DESC";
    $trns_res = mysqli_query($conn, $sql_all);
    $allTrns = [];
    while ($r = mysqli_fetch_assoc($trns_res)) $allTrns[] = $r;
} else {
    require('../../scripts/get_transactions.php');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../../assets/img/pay.png" type="image/x-icon">
    <title>История транзакций</title>
    <link href="./css/index/mainMobile.css" rel="stylesheet">
    <link href="./css/index/table.css" media="(min-width: 600px)" rel="stylesheet">
    <link href="./css/index/desktop.css" media="(min-width: 900px)" rel="stylesheet">
    <link href="./css/profile/mainMobile.css" rel="stylesheet">
    <link href="./css/table/mainMobile.css" rel="stylesheet">
    <link href="./css/table/tablet.css" media="(min-width: 600px)" rel="stylesheet">
    <link href="./css/table/desktop.css" media="(min-width: 900px)" rel="stylesheet">
    <link rel="stylesheet" href="./css/all.min.css"/>
    <link rel="stylesheet" href="./css/common.css"/>
    <style>
        .badge-debit  { background:#fde8e6; color:#e74a3b; border-radius:5px; padding:2px 8px; font-size:.78rem; font-weight:700; }
        .badge-credit { background:#e6f9f1; color:#1cc88a; border-radius:5px; padding:2px 8px; font-size:.78rem; font-weight:700; }
        .badge-topup  { background:#e8f0fe; color:#4e73df; border-radius:5px; padding:2px 8px; font-size:.78rem; font-weight:700; }
        .badge-service { background:#f3eafe; color:#6f42c1; border-radius:5px; padding:2px 8px; font-size:.78rem; font-weight:700; }
        .trn-filters { display:flex; justify-content:space-between; flex-wrap:wrap; gap:14px; margin-bottom:16px; align-items:center; }
        .trn-filter-types { display:flex; flex-wrap:wrap; gap:8px; }
        .trn-fbtn { border:1px solid #d1d3e2; background:#fff; color:#555; border-radius:20px; padding:6px 16px; font-size:.8rem; font-weight:700; cursor:pointer; transition:all .15s; }
        .trn-fbtn:hover { border-color:#4e73df; color:#4e73df; }
        .trn-fbtn.active { background:#4e73df; border-color:#4e73df; color:#fff; }
        .trn-filter-dates { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .trn-filter-dates label { font-size:.78rem; font-weight:700; color:#666; display:flex; align-items:center; gap:5px; }
        .trn-filter-dates input[type=date] { border:1px solid #d1d3e2; border-radius:7px; padding:6px 9px; font-size:.82rem; background:#fafbff; outline:none; }
        .trn-filter-dates input[type=date]:focus { border-color:#4e73df; }
        .trn-reset { border:none; background:#f1f3f9; color:#777; border-radius:7px; padding:7px 12px; font-size:.78rem; font-weight:700; cursor:pointer; }
        .trn-reset:hover { background:#e74a3b; color:#fff; }
    </style>
</head>
<body>
<div id="wrapper">
    <div id="content-wrapper">
        <?php require('top_navbar.php'); ?>
        <div class="index-content container-main">
            <div class="dashboard-header d-flex justify-between" style="align-items:center;">
                <h3><?php echo $isAdmin ? 'Все транзакции' : 'История транзакций'; ?></h3>
                <a href="<?php echo $isAdmin ? '../../scripts/admin_statement_generator.php' : '../../scripts/statement_generator.php'; ?>"
                   style="display:inline-flex;align-items:center;gap:7px;background:#4e73df;color:#fff;border:none;
                          border-radius:7px;padding:9px 18px;font-size:13px;font-weight:600;text-decoration:none;
                          box-shadow:0 2px 8px rgba(78,115,223,.25);transition:background .2s;"
                   onmouseover="this.style.background='#3757c4'" onmouseout="this.style.background='#4e73df'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <?php echo $isAdmin ? 'Скачать полный отчёт PDF' : 'Скачать выписку PDF'; ?>
                </a>
            </div>
            <div class="overview-row row d-flex">
                <div class="earnings">
                    <div class="earning-container row2-bgEdit">
                        <div class="earning-header d-flex justify-between">
                            <h6 class="earning-header-text"><?php echo $isAdmin ? 'Транзакции всех пользователей' : 'Все транзакции'; ?></h6>
                        </div>
                        <div class="earning-body">
                            <div class="table-itself margin-column-form">
                                <?php if ($isAdmin): ?>
                                <table><thead><tr>
                                    <th>Тип</th><th>От</th><th>Кому</th><th>Сумма</th><th>Примечание</th><th>Дата</th>
                                </tr></thead><tbody>
                                <?php foreach ($allTrns as $trn):
                                    $date    = date("d.m.Y H:i", strtotime($trn['DateTime']));
                                    $isTopup = ($trn['Sender'] == 999);
                                    $type    = $isTopup ? 'Пополнение' : 'Перевод';
                                    $badgeClass = $isTopup ? 'badge-topup' : 'badge-debit';
                                ?>
                                <tr>
                                    <td><span class="<?php echo $badgeClass; ?>"><?php echo $type; ?></span></td>
                                    <td><?php echo $isTopup ? 'Администратор' : htmlspecialchars($trn['SenderName']) . ' (#' . $trn['Sender'] . ')'; ?></td>
                                    <td><?php echo htmlspecialchars($trn['ReceiverName']) . ' (#' . $trn['Receiver'] . ')'; ?></td>
                                    <td><?php echo $trn['Amount']; ?></td>
                                    <td><?php echo htmlspecialchars($trn['Remarks']); ?></td>
                                    <td><?php echo $date; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody></table>
                                <?php else: ?>
                                <!-- Фильтры -->
                                <div class="trn-filters">
                                    <div class="trn-filter-types">
                                        <button type="button" class="trn-fbtn active" data-type="all">Все</button>
                                        <button type="button" class="trn-fbtn" data-type="received">Получение</button>
                                        <button type="button" class="trn-fbtn" data-type="sent">Отправленные</button>
                                        <button type="button" class="trn-fbtn" data-type="service">Оплата сервисов</button>
                                    </div>
                                    <div class="trn-filter-dates">
                                        <label>С <input type="date" id="trnFrom"></label>
                                        <label>По <input type="date" id="trnTo"></label>
                                        <button type="button" class="trn-reset" id="trnReset"><i class="fas fa-times"></i> Сбросить</button>
                                    </div>
                                </div>
                                <table><thead><tr>
                                    <th>Тип</th><th>Описание</th><th>Сумма</th><th>Примечание</th><th>Дата</th>
                                </tr></thead><tbody id="trnTableBody">
                                <?php foreach ($trns as $trn):
                                    $dispDate = date("d.m.Y", strtotime($trn['DateTime']));
                                    $dataDate = date("Y-m-d", strtotime($trn['DateTime']));
                                    $sender   = $trn['Sender'];
                                    $receiver = $trn['Receiver'];
                                    $amount   = $trn['Amount'];
                                    $remarks  = $trn['Remarks'];

                                    // Определяем тип операции
                                    $isService = ($sender == $accNo && $receiver >= 8000 && $receiver < 9000);
                                    if ($isService) {
                                        $rowType = 'service';
                                    } elseif ($sender == $accNo) {
                                        $rowType = 'sent';
                                    } else {
                                        $rowType = 'received';
                                    }
                                ?>
                                <?php if ($rowType === 'service'): ?>
                                    <tr data-type="service" data-date="<?php echo $dataDate; ?>">
                                        <td><span class="badge-service">Сервис</span></td>
                                        <td>Оплата услуги</td>
                                        <td><?php echo $amount; ?></td>
                                        <td><?php echo htmlspecialchars($remarks); ?></td>
                                        <td><?php echo $dispDate; ?></td>
                                    </tr>
                                <?php elseif ($rowType === 'sent'): ?>
                                    <tr data-type="sent" data-date="<?php echo $dataDate; ?>">
                                        <td><span class="badge-debit">Отправлено</span></td>
                                        <td>Перевод получателю #<?php echo $receiver; ?></td>
                                        <td><?php echo $amount; ?></td>
                                        <td><?php echo htmlspecialchars($remarks); ?></td>
                                        <td><?php echo $dispDate; ?></td>
                                    </tr>
                                <?php else: ?>
                                    <tr data-type="received" data-date="<?php echo $dataDate; ?>">
                                        <td><span class="<?php echo $sender == 999 ? 'badge-topup' : 'badge-credit'; ?>"><?php echo $sender == 999 ? 'Пополнение' : 'Получение'; ?></span></td>
                                        <td><?php echo $sender == 999 ? 'Пополнение от Администратора' : 'Перевод от #' . $sender; ?></td>
                                        <td><?php echo $amount; ?></td>
                                        <td><?php echo htmlspecialchars($remarks); ?></td>
                                        <td><?php echo $dispDate; ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php endforeach; ?>
                                <tr id="trnNoResults" style="display:none;"><td colspan="5" style="text-align:center;color:#999;padding:18px;">Нет операций по выбранным фильтрам</td></tr>
                                </tbody></table>
                                <script>
                                (function () {
                                    var activeType = 'all';
                                    var fromEl = document.getElementById('trnFrom');
                                    var toEl   = document.getElementById('trnTo');
                                    var resetBtn = document.getElementById('trnReset');
                                    var btns   = document.querySelectorAll('.trn-fbtn');
                                    var body   = document.getElementById('trnTableBody');
                                    var noRes  = document.getElementById('trnNoResults');
                                    if (!body) return;

                                    function apply() {
                                        var rows = body.querySelectorAll('tr[data-type]');
                                        var visible = 0;
                                        rows.forEach(function (r) {
                                            var t = r.getAttribute('data-type');
                                            var d = r.getAttribute('data-date');
                                            var okType = (activeType === 'all' || t === activeType);
                                            var okDate = true;
                                            if (fromEl.value && d < fromEl.value) okDate = false;
                                            if (toEl.value   && d > toEl.value)   okDate = false;
                                            if (okType && okDate) { r.style.display = ''; visible++; }
                                            else { r.style.display = 'none'; }
                                        });
                                        if (noRes) noRes.style.display = visible === 0 ? '' : 'none';
                                    }

                                    btns.forEach(function (b) {
                                        b.addEventListener('click', function () {
                                            btns.forEach(function (x) { x.classList.remove('active'); });
                                            b.classList.add('active');
                                            activeType = b.getAttribute('data-type');
                                            apply();
                                        });
                                    });
                                    fromEl.addEventListener('change', apply);
                                    toEl.addEventListener('change', apply);
                                    resetBtn.addEventListener('click', function () {
                                        activeType = 'all';
                                        btns.forEach(function (x) { x.classList.remove('active'); });
                                        btns[0].classList.add('active');
                                        fromEl.value = ''; toEl.value = '';
                                        apply();
                                    });
                                })();
                                </script>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require('bottom_nav.php'); ?>
</body>
</html>

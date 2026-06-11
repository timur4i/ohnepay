<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../login.php?msg=Пожалуйста, войдите в систему');
    exit;
}
require('../../configs/db.php');
require('../../scripts/card_brand.php');
require('pp_check.php');
require('admin_check.php');
require('../../scripts/get_userinfo.php');

$error = '';
if (isset($_GET['msg'])) { $error = $_GET['msg']; }

$primaryAccNo = $_SESSION['AccNo'];
$cardError = '';
$cards = [];
$mainBalance = 0;
$supportMessages = [];

if (!$isAdmin) {
    // Текущий баланс основного счёта
    $mb = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Balance FROM balance WHERE AccNo = '$primaryAccNo'"));
    $mainBalance = $mb ? (float)$mb['Balance'] : 0;

    // ── Перевод между картами / основным счётом ──
    if (isset($_POST['card_transfer'])) {
        $from   = $_POST['from_wallet'] ?? '';
        $to     = $_POST['to_wallet'] ?? '';
        $amount = (float)($_POST['c_amount'] ?? 0);

        $getBal = function ($wallet) use ($conn, $primaryAccNo) {
            if ($wallet === 'main') {
                $d = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Balance FROM balance WHERE AccNo = '$primaryAccNo'"));
                return $d ? (float)$d['Balance'] : null;
            }
            $id = (int)$wallet;
            $d = mysqli_fetch_assoc(mysqli_query($conn, "SELECT Balance FROM cards WHERE id = '$id' AND OwnerAccNo = '$primaryAccNo'"));
            return $d ? (float)$d['Balance'] : null;
        };
        $setBal = function ($wallet, $newBal) use ($conn, $primaryAccNo) {
            if ($wallet === 'main') {
                mysqli_query($conn, "UPDATE balance SET Balance = '$newBal' WHERE AccNo = '$primaryAccNo'");
            } else {
                $id = (int)$wallet;
                mysqli_query($conn, "UPDATE cards SET Balance = '$newBal' WHERE id = '$id' AND OwnerAccNo = '$primaryAccNo'");
            }
        };

        $fromBal = $getBal($from);
        $toBal   = $getBal($to);

        if ($from === $to) {
            $cardError = 'Выберите разные счёт/карту';
        } elseif ($fromBal === null || $toBal === null) {
            $cardError = 'Счёт или карта не найдены';
        } elseif ($amount <= 0) {
            $cardError = 'Введите сумму перевода';
        } elseif ($fromBal < $amount) {
            $cardError = 'Недостаточно средств';
        } else {
            $setBal($from, $fromBal - $amount);
            $setBal($to,   $toBal + $amount);
            header('Location: transfer.php?msg=Перевод между картами выполнен');
            exit;
        }
    }

    // Список карт пользователя
    $cres = mysqli_query($conn, "SELECT * FROM cards WHERE OwnerAccNo = '$primaryAccNo' ORDER BY id ASC");
    while ($row = mysqli_fetch_assoc($cres)) { $cards[] = $row; }
} else {
    // Обращения пользователей в поддержку (для администратора)
    $sres = mysqli_query($conn, "SELECT * FROM support_messages ORDER BY CreatedAt DESC");
    if ($sres) { while ($row = mysqli_fetch_assoc($sres)) { $supportMessages[] = $row; } }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../../assets/img/pay.png" type="image/x-icon">
    <title><?php echo $isAdmin ? 'Пополнение — Администратор' : 'Перевод — ohnePay'; ?></title>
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
        .services-grid { display:flex; flex-wrap:wrap; gap:14px; }
        .service-tile { display:flex; flex-direction:column; align-items:center; gap:10px; width:130px; padding:18px 10px; background:#fff; border:1px solid #e8eaf0; border-radius:12px; cursor:pointer; transition:box-shadow .2s, transform .15s; }
        .service-tile:hover { box-shadow:0 4px 16px rgba(0,0,0,.1); transform:translateY(-2px); }
        .service-ico { width:48px; height:48px; border-radius:12px; color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.25rem; }
        .service-name { font-size:.82rem; font-weight:700; color:#444; text-align:center; }
        .service-modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:2000; align-items:center; justify-content:center; }
        .service-modal-overlay.open { display:flex; }
        .service-modal { background:#fff; border-radius:12px; padding:26px; width:92%; max-width:380px; box-shadow:0 8px 40px rgba(0,0,0,.2); }
        .service-modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
        .service-modal-header h5 { font-size:1rem; font-weight:700; color:#333; margin:0; }
        .service-modal-close { background:none; border:none; font-size:1.4rem; color:#aaa; cursor:pointer; }
        .sf-group { margin-bottom:14px; }
        .sf-group label { display:block; font-size:.8rem; font-weight:700; color:#555; margin-bottom:5px; }
        .sf-group input, .sf-group select { width:100%; padding:10px 12px; border:1px solid #d1d3e2; border-radius:7px; font-size:.92rem; background:#fafbff; outline:none; }
        .sf-group input:focus, .sf-group select:focus { border-color:#4e73df; }
        .sf-submit { width:100%; padding:11px; background:#1cc88a; color:#fff; border:none; border-radius:7px; font-size:.95rem; font-weight:700; cursor:pointer; }
        .sf-submit:hover { background:#13855c; }
        .flash-banner { border-radius:8px; padding:9px 14px; font-size:.85rem; font-weight:600; margin-bottom:16px; }
        .flash-ok  { background:#e8f0fe; color:#224abe; border:1px solid #c7d6fb; }
        .flash-bad { background:#fde8e6; color:#c0392b; border:1px solid #f5c6cb; }
        .ct-box { }
        .ct-row { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; }
        .ct-field { display:flex; flex-direction:column; gap:4px; flex:1; min-width:160px; }
        .ct-field label { font-size:.78rem; font-weight:700; color:#555; }
        .ct-field select, .ct-field input { padding:10px 12px; border:1px solid #d1d3e2; border-radius:7px; font-size:.9rem; background:#fafbff; outline:none; }
        .ct-field select:focus, .ct-field input:focus { border-color:#4e73df; }
        .ct-submit { background:#1cc88a; color:#fff; border:none; border-radius:7px; padding:11px 22px; font-size:.88rem; font-weight:700; cursor:pointer; height:fit-content; }
        .ct-submit:hover { background:#13855c; }
        .support-list { display:flex; flex-direction:column; gap:12px; }
        .support-item { border:1px solid #e8eaf0; border-left:4px solid #4e73df; border-radius:8px; padding:13px 16px; background:#fbfcff; }
        .support-item-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:6px; }
        .support-subject { font-weight:700; color:#333; font-size:.9rem; }
        .support-meta { font-size:.74rem; color:#999; }
        .support-msg { font-size:.86rem; color:#555; line-height:1.45; white-space:pre-wrap; }
        .support-empty { color:#999; font-size:.88rem; padding:10px 0; }
        /* ── Сворачиваемые секции перевода ── */
        .collapsible-header { cursor:pointer; user-select:none; }
        .collapsible-header .collapse-arrow { transition:transform .25s; color:#999; font-size:.85rem; margin-left:8px; }
        .collapsible-section.open .collapse-arrow { transform:rotate(180deg); }
        .collapsible-body { display:none; }
        .collapsible-section.open .collapsible-body { display:block; }
        .collapse-hint { font-size:.74rem; color:#aaa; font-weight:500; margin-left:auto; margin-right:10px; }
        .collapsible-section.open .collapse-hint { display:none; }
    </style>
</head>
<body class="transfer">
<div id="wrapper">
    <div id="content-wrapper">
        <?php require('top_navbar.php'); ?>
        <div class="index-content container-main">
            <div class="dashboard-header d-flex justify-between">
                <h3><?php echo $isAdmin ? 'Пополнение баланса' : 'Перевод средств'; ?></h3>
            </div>

            <?php if (!empty($error)): ?>
                <div class="flash-banner flash-ok"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if (!empty($cardError)): ?>
                <div class="flash-banner flash-bad"><?php echo htmlspecialchars($cardError); ?></div>
            <?php endif; ?>

            <?php if (!$isAdmin): ?>
            <!-- ════════════ ПЕРЕВОД МЕЖДУ КАРТАМИ (свёрнуто по умолчанию) ════════════ -->
            <div class="overview-row row d-flex">
                <div class="revenue" style="width:100%;">
                    <div class="revenue-container row2-bgEdit collapsible-section" id="cardTransferSection">
                        <div class="revenue-header d-flex justify-between collapsible-header" data-toggle="cardTransferSection">
                            <h6 class="revenue-header-text"><i class="fas fa-random" style="color:#1cc88a;margin-right:6px;"></i>Перевод между картами</h6>
                            <span class="collapse-hint">Нажмите, чтобы развернуть</span>
                            <i class="fas fa-chevron-down collapse-arrow"></i>
                        </div>
                        <div class="user-setting-body project-body collapsible-body">
                            <form method="POST" class="ct-box">
                                <div class="ct-row">
                                    <div class="ct-field">
                                        <label>Откуда</label>
                                        <select name="from_wallet" required>
                                            <option value="main">Основной счёт (<?php echo number_format($mainBalance, 2); ?>)</option>
                                            <?php foreach ($cards as $card):
                                                $l4 = substr(preg_replace('/\D/', '', (string)$card['CardNumber']), -4);
                                                $cb = cardBrandInfo($card['CardNumber']);
                                                $lbl = $cb['bankName'] ? ($cb['bankName'] . ' · ' . $cb['systemName']) : ($cb['system'] !== 'other' ? $cb['systemName'] : 'Карта'); ?>
                                            <option value="<?php echo (int)$card['id']; ?>"><?php echo htmlspecialchars($lbl); ?> •••• <?php echo $l4; ?> (<?php echo number_format((float)$card['Balance'], 2); ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="ct-field">
                                        <label>Куда</label>
                                        <select name="to_wallet" required>
                                            <option value="main">Основной счёт (<?php echo number_format($mainBalance, 2); ?>)</option>
                                            <?php foreach ($cards as $card):
                                                $l4 = substr(preg_replace('/\D/', '', (string)$card['CardNumber']), -4);
                                                $cb = cardBrandInfo($card['CardNumber']);
                                                $lbl = $cb['bankName'] ? ($cb['bankName'] . ' · ' . $cb['systemName']) : ($cb['system'] !== 'other' ? $cb['systemName'] : 'Карта'); ?>
                                            <option value="<?php echo (int)$card['id']; ?>"><?php echo htmlspecialchars($lbl); ?> •••• <?php echo $l4; ?> (<?php echo number_format((float)$card['Balance'], 2); ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="ct-field" style="max-width:170px;">
                                        <label>Сумма</label>
                                        <input type="number" name="c_amount" min="1" step="0.01" placeholder="0.00" required>
                                    </div>
                                    <button class="ct-submit" type="submit" name="card_transfer">
                                        <i class="fas fa-paper-plane" style="margin-right:5px;"></i>Перевести
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <div class="overview-row row d-flex">
                <div class="revenue">
                    <div class="revenue-container row2-bgEdit <?php echo $isAdmin ? '' : 'collapsible-section'; ?>" id="userTransferSection">
                        <div class="revenue-header d-flex justify-between <?php echo $isAdmin ? '' : 'collapsible-header" data-toggle="userTransferSection'; ?>">
                            <h6 class="revenue-header-text"><?php echo $isAdmin ? 'Пополнить баланс пользователя' : '<i class="fas fa-user-friends" style="color:#4e73df;margin-right:6px;"></i>Перевод другому пользователю'; ?></h6>
                            <?php if ($isAdmin): ?>
                            <button class="button-nobg" type="button"><i class="fas fa-ellipsis-v"></i></button>
                            <?php else: ?>
                            <span class="collapse-hint">Нажмите, чтобы развернуть</span>
                            <i class="fas fa-chevron-down collapse-arrow"></i>
                            <?php endif; ?>
                        </div>
                        <div class="user-setting-body project-body <?php echo $isAdmin ? '' : 'collapsible-body'; ?>">

                            <?php if ($isAdmin): ?>
                            <!-- Форма пополнения (Администратор) -->
                            <form action="../../scripts/admin_topup.php" method="POST" id="topupForm">
                                <div class="form-row d-flex justify-between">
                                    <div class="form-row-col d-flex flex-direction-column">
                                        <label class="form-label"><strong>Номер счёта</strong></label>
                                        <input class="form-control-prof" type="text" id="topup_account_display"
                                               placeholder="9860 1701 1221 0000" maxlength="19" autocomplete="off">
                                        <input type="hidden" id="topup_accNo" name="receiver_accNo">
                                    </div>
                                </div>
                                <div class="form-row d-flex justify-between">
                                    <div class="form-row-col d-flex flex-direction-column">
                                        <label class="form-label"><strong>Сумма</strong></label>
                                        <input class="form-control-prof" type="number" id="topup_amount" name="amount" min="1">
                                    </div>
                                </div>
                                <small id="error-code" class="error-font"><?php echo $error; ?></small>
                                <div class="form-row">
                                    <div class="form-row-button text-center">
                                        <button class="button-profile" name="submit" type="submit">
                                            <svg class="btn-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Пополнить
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <?php else: ?>
                            <!-- Форма перевода (Пользователь) -->
                            <form action="../../scripts/bal_transfer.php" method="POST" id="transferForm">
                                <input type="hidden" id="receiver_accNo" name="receiver_accNo">
                                <div class="form-row d-flex justify-between">
                                    <div class="form-row-col d-flex flex-direction-column">
                                        <label class="form-label"><strong>Номер счёта получателя</strong></label>
                                        <input class="form-control-prof" type="text" id="receiver_account_display"
                                               placeholder="9860 1701 1221 0000" maxlength="19" autocomplete="off">
                                    </div>
                                </div>
                                <div class="form-row d-flex justify-between">
                                    <div class="form-row-col d-flex flex-direction-column">
                                        <label class="form-label"><strong>Сумма</strong></label>
                                        <input class="form-control-prof" type="number" id="amount" name="amount">
                                    </div>
                                </div>
                                <div class="form-row d-flex justify-between">
                                    <div class="form-row-col d-flex flex-direction-column">
                                        <label class="form-label"><strong>Примечание</strong></label>
                                        <input class="form-control-prof" type="text" id="remarks" name="remarks">
                                    </div>
                                </div>
                                <small id="error-code" class="error-font"><?php echo $error; ?></small>
                                <div class="form-row">
                                    <div class="form-row-button text-center">
                                        <button class="button-profile" name="submit" id="submit" type="submit">
                                            <svg class="btn-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>Перевести
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            </div>

            <?php if ($isAdmin): ?>
            <!-- ════════════ ОБРАЩЕНИЯ В ПОДДЕРЖКУ ════════════ -->
            <div class="overview-row row d-flex">
                <div class="revenue" style="width:100%;">
                    <div class="revenue-container row2-bgEdit">
                        <div class="revenue-header d-flex justify-between">
                            <h6 class="revenue-header-text"><i class="fas fa-headset" style="color:#4e73df;margin-right:6px;"></i>Обращения в поддержку</h6>
                        </div>
                        <div class="user-setting-body project-body">
                            <?php if (empty($supportMessages)): ?>
                            <div class="support-empty">Обращений пока нет.</div>
                            <?php else: ?>
                            <div class="support-list">
                                <?php foreach ($supportMessages as $sm): ?>
                                <div class="support-item">
                                    <div class="support-item-head">
                                        <span class="support-subject"><?php echo htmlspecialchars($sm['Subject']); ?></span>
                                        <span class="support-meta"><?php echo htmlspecialchars($sm['Name']); ?> · <?php echo date('d.m.Y H:i', strtotime($sm['CreatedAt'])); ?></span>
                                    </div>
                                    <div class="support-msg"><?php echo htmlspecialchars($sm['Message']); ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!$isAdmin): ?>
            <!-- ════════════ ОПЛАТА ПО УСЛУГАМ ════════════ -->
            <?php
            $services = [
                ['code'=>8001,'title'=>'Связь','icon'=>'fa-mobile-alt','color'=>'#4e73df','providers'=>['Beeline','Ucell','Mobiuz','Uztelecom Mobile','Humans'],'field'=>'Номер телефона','ph'=>'+998 90 123 45 67'],
                ['code'=>8002,'title'=>'Рестораны','icon'=>'fa-utensils','color'=>'#e74a3b','providers'=>['Plov Center','Caffeine','Evos','Oqtepa Lavash'],'field'=>'Номер счёта / стола','ph'=>'№ счёта'],
                ['code'=>8003,'title'=>'Такси Яндекс','icon'=>'fa-taxi','color'=>'#f6c23e','providers'=>['Яндекс Go','MyTaxi'],'field'=>'Номер заказа','ph'=>'№ поездки'],
                ['code'=>8004,'title'=>'Образование (контракт)','icon'=>'fa-graduation-cap','color'=>'#1cc88a','providers'=>['Оплата контракта'],'field'=>'ID студента','ph'=>'ID студента'],
                ['code'=>8005,'title'=>'Интернет','icon'=>'fa-wifi','color'=>'#36b9cc','providers'=>['Uztelecom','Beeline Internet','TPS','Comnet','Turon Telecom'],'field'=>'Логин / лицевой счёт','ph'=>'Логин абонента'],
                ['code'=>8006,'title'=>'Электроэнергия','icon'=>'fa-bolt','color'=>'#f6c23e','providers'=>['Худудий электр тармоклари'],'field'=>'Лицевой счёт','ph'=>'Код абонента'],
                ['code'=>8007,'title'=>'Газ','icon'=>'fa-fire','color'=>'#fd7e14','providers'=>['Худудгазтаъминот'],'field'=>'Лицевой счёт','ph'=>'Код абонента'],
                ['code'=>8008,'title'=>'Вода','icon'=>'fa-tint','color'=>'#36b9cc','providers'=>['Сувсоз (Тошкент)','Сувокова (регионы)'],'field'=>'Лицевой счёт','ph'=>'Код абонента'],
                ['code'=>8009,'title'=>'ТВ и онлайн-кино','icon'=>'fa-tv','color'=>'#6f42c1','providers'=>['Uzdigital TV','Sevimli TV','iTV','Кинотеатр онлайн'],'field'=>'Номер договора','ph'=>'№ договора'],
                ['code'=>8010,'title'=>'Госуслуги и штрафы','icon'=>'fa-landmark','color'=>'#858796','providers'=>['Штрафы ГУБДД','Госпошлина','Налоги'],'field'=>'Номер документа / ИНН','ph'=>'№ постановления'],
                ['code'=>8011,'title'=>'Погашение кредита','icon'=>'fa-hand-holding-usd','color'=>'#1cc88a','providers'=>['Капиталбанк','Хамкорбанк','Ипотека-банк','Анор банк','TBC Bank'],'field'=>'Номер кредитного договора','ph'=>'№ договора'],
                ['code'=>8012,'title'=>'Игры и сервисы','icon'=>'fa-gamepad','color'=>'#e83e8c','providers'=>['Steam','PUBG Mobile UC','Google Play','App Store'],'field'=>'ID аккаунта','ph'=>'ID игрока / аккаунта'],
                ['code'=>8013,'title'=>'Благотворительность','icon'=>'fa-heart','color'=>'#e74a3b','providers'=>['Эзгу амал','Мехр-шафкат'],'field'=>'Назначение','ph'=>'Комментарий'],
                ['code'=>8014,'title'=>'Парковка','icon'=>'fa-parking','color'=>'#4e73df','providers'=>['Toshkent Parking'],'field'=>'Гос. номер авто','ph'=>'01 A 123 BC'],
            ];
            ?>
            <div class="overview-row row d-flex">
                <div class="revenue" style="width:100%;">
                    <div class="revenue-container row2-bgEdit">
                        <div class="revenue-header d-flex justify-between">
                            <h6 class="revenue-header-text"><i class="fas fa-bolt" style="color:#4e73df;margin-right:6px;"></i>Оплата по услугам</h6>
                        </div>
                        <div class="user-setting-body project-body">
                            <div class="services-grid">
                                <?php foreach ($services as $sv): ?>
                                <button type="button" class="service-tile"
                                        data-code="<?php echo $sv['code']; ?>"
                                        data-title="<?php echo htmlspecialchars($sv['title'], ENT_QUOTES); ?>"
                                        data-providers="<?php echo htmlspecialchars(implode('|', $sv['providers']), ENT_QUOTES); ?>"
                                        data-field="<?php echo htmlspecialchars($sv['field'], ENT_QUOTES); ?>"
                                        data-ph="<?php echo htmlspecialchars($sv['ph'], ENT_QUOTES); ?>">
                                    <span class="service-ico" style="background:<?php echo $sv['color']; ?>;"><i class="fas <?php echo $sv['icon']; ?>"></i></span>
                                    <span class="service-name"><?php echo htmlspecialchars($sv['title']); ?></span>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php if (!$isAdmin): ?>
<!-- Модальное окно оплаты услуги -->
<div class="service-modal-overlay" id="serviceModal">
    <div class="service-modal">
        <div class="service-modal-header">
            <h5 id="serviceModalTitle"><i class="fas fa-bolt" style="color:#4e73df;margin-right:6px;"></i>Оплата услуги</h5>
            <button class="service-modal-close" id="closeServiceModal" type="button">&times;</button>
        </div>
        <form action="../../scripts/service_payment.php" method="POST" id="serviceForm">
            <input type="hidden" name="service_code"  id="sf_code">
            <input type="hidden" name="service_title" id="sf_title">
            <div class="sf-group">
                <label>Поставщик услуги</label>
                <select name="provider" id="sf_provider" required></select>
            </div>
            <div class="sf-group">
                <label id="sf_field_label">Идентификатор</label>
                <input type="text" name="identifier" id="sf_identifier" autocomplete="off" required>
            </div>
            <div class="sf-group">
                <label>Сумма</label>
                <input type="number" name="amount" id="sf_amount" min="1" step="0.01" placeholder="0.00" required>
            </div>
            <button class="sf-submit" type="submit" name="pay_service">
                <i class="fas fa-check" style="margin-right:6px;"></i>Оплатить
            </button>
        </form>
    </div>
</div>
<?php endif; ?>
<?php require('bottom_nav.php'); ?>
<script>
function initAccountInput(displayId, hiddenId, formId) {
    var displayEl = document.getElementById(displayId);
    var hiddenEl  = document.getElementById(hiddenId);
    var formEl    = formId ? document.getElementById(formId) : null;
    if (!displayEl) return;
    function formatAcc(digits) { return digits.replace(/(.{4})/g, '$1 ').trim(); }
    displayEl.addEventListener('input', function() {
        var raw = this.value.replace(/\D/g, '').substring(0, 16);
        this.value = formatAcc(raw);
        if (raw.length === 16 && raw.startsWith('986017011221')) {
            hiddenEl.value = parseInt(raw.substring(12), 10).toString();
        } else { hiddenEl.value = ''; }
    });
    displayEl.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace') {
            var raw = this.value.replace(/\D/g, '');
            if (raw.length > 0) { raw = raw.slice(0, -1); this.value = formatAcc(raw); e.preventDefault(); }
        }
    });
    if (formEl) {
        formEl.addEventListener('submit', function(e) {
            var raw = displayEl.value.replace(/\D/g, '');
            if (raw.length !== 16 || !raw.startsWith('986017011221')) {
                e.preventDefault(); displayEl.style.borderColor = 'red'; displayEl.focus(); return;
            }
            displayEl.style.borderColor = '';
            hiddenEl.value = parseInt(raw.substring(12), 10).toString();
        });
    }
}
<?php if ($isAdmin): ?>
initAccountInput('topup_account_display', 'topup_accNo', 'topupForm');
<?php else: ?>
initAccountInput('receiver_account_display', 'receiver_accNo', 'transferForm');

// ── Сворачиваемые секции перевода (свёрнуты по умолчанию) ──
(function () {
    document.querySelectorAll('.collapsible-header').forEach(function (h) {
        h.addEventListener('click', function () {
            var sec = document.getElementById(h.dataset.toggle);
            if (sec) sec.classList.toggle('open');
        });
    });
    <?php if (!empty($cardError)): ?>
    // Ошибка перевода между картами — разворачиваем секцию
    var cts = document.getElementById('cardTransferSection');
    if (cts) cts.classList.add('open');
    <?php endif; ?>
    <?php if (!empty($error)): ?>
    // Сообщение после операции — разворачиваем секцию перевода пользователю
    var uts = document.getElementById('userTransferSection');
    if (uts && <?php echo json_encode(mb_stripos($error, 'между картами') === false); ?>) uts.classList.add('open');
    else { var c2 = document.getElementById('cardTransferSection'); if (c2) c2.classList.add('open'); }
    <?php endif; ?>
})();
<?php endif; ?>
</script>
<script>
(function () {
    var modal    = document.getElementById('serviceModal');
    if (!modal) return;
    var closeBtn = document.getElementById('closeServiceModal');
    var tiles    = document.querySelectorAll('.service-tile');
    var titleEl  = document.getElementById('serviceModalTitle');
    var codeEl   = document.getElementById('sf_code');
    var stitleEl = document.getElementById('sf_title');
    var provEl   = document.getElementById('sf_provider');
    var fieldLbl = document.getElementById('sf_field_label');
    var identEl  = document.getElementById('sf_identifier');

    tiles.forEach(function (t) {
        t.addEventListener('click', function () {
            var title = t.dataset.title;
            codeEl.value   = t.dataset.code;
            stitleEl.value = title;
            titleEl.innerHTML = '<i class="fas fa-bolt" style="color:#4e73df;margin-right:6px;"></i>' + title;
            provEl.innerHTML = t.dataset.providers.split('|').map(function (p) {
                return '<option value="' + p + '">' + p + '</option>';
            }).join('');
            fieldLbl.textContent = t.dataset.field;
            identEl.placeholder  = t.dataset.ph;
            identEl.value = '';
            document.getElementById('sf_amount').value = '';
            modal.classList.add('open');
        });
    });
    closeBtn.addEventListener('click', function () { modal.classList.remove('open'); });
    modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('open'); });
})();
</script>
</body>
</html>

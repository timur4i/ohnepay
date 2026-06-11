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

$error = '';
if (isset($_GET['msg'])) { $error = $_GET['msg']; }

function formatAccountNo($accNo) {
    $last4 = str_pad((string)$accNo, 4, '0', STR_PAD_LEFT);
    return "9860 1701 1221 " . $last4;
}
function fmtCardNo($num) {
    $num = preg_replace('/\D/', '', (string)$num);
    return trim(chunk_split($num, 4, ' '));
}

// ══════════════════════════════════════════
// ПАНЕЛЬ АДМИНИСТРАТОРА
// ══════════════════════════════════════════
if ($isAdmin) {
    $users_sql = "SELECT u.AccNo, u.Name, u.Email, b.Balance
                  FROM userinfo u
                  LEFT JOIN balance b ON u.AccNo = b.AccNo
                  ORDER BY u.AccNo ASC";
    $users_res = mysqli_query($conn, $users_sql);
    $allUsers  = [];
    while ($row = mysqli_fetch_assoc($users_res)) {
        // Карты пользователя
        $card_res = mysqli_query($conn, "SELECT CardNumber, Balance FROM cards WHERE OwnerAccNo = '{$row['AccNo']}' ORDER BY id ASC");
        $userCards = [];
        while ($cd = mysqli_fetch_assoc($card_res)) {
            $userCards[] = $cd;
        }
        $row['Cards'] = $userCards;
        $allUsers[] = $row;
    }

    $showWelcome = true;
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../../assets/img/pay.png" type="image/x-icon">
    <title>Панель администратора — ohnePay</title>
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
        .admin-stat-cards { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:22px; }
        .admin-stat-card { flex:1; min-width:120px; background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,.07); padding:16px 18px; display:flex; flex-direction:column; gap:4px; }
        .admin-stat-label { font-size:.78rem; color:#888; font-weight:600; }
        .admin-stat-val { font-size:1.5rem; font-weight:800; color:#333; }
        .users-section { background:#fff; border-radius:12px; box-shadow:0 2px 15px rgba(0,0,0,.07); padding:20px; margin-bottom:24px; }
        .users-section h6 { font-size:1rem; font-weight:700; color:#555; margin-bottom:16px; }
        .user-card { border:1px solid #e8eaf0; border-radius:10px; padding:14px 16px; margin-bottom:12px; }
        .user-card-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; }
        .user-name { font-weight:700; color:#333; font-size:.95rem; }
        .user-email { font-size:.8rem; color:#888; }
        .user-balance { background:linear-gradient(135deg,#4e73df,#224abe); color:#fff; border-radius:8px; padding:4px 14px; font-weight:700; font-size:.88rem; }
        .user-accounts-list { display:flex; flex-wrap:wrap; gap:8px; }
        .user-acc-chip { background:#f0f3ff; color:#4e73df; border-radius:6px; padding:4px 10px; font-size:.78rem; font-weight:700; font-family:'Courier New',monospace; }
        .user-acc-chip.sub { background:#f0faf5; color:#1cc88a; display:inline-flex; align-items:center; gap:6px; }
        .user-acc-chip.sub img { height:16px; max-width:30px; object-fit:contain; }
        .acc-chip-label { font-size:.62rem; font-weight:700; text-transform:uppercase; opacity:.7; margin-bottom:2px; }
        .no-user-cards { font-size:.76rem; color:#aaa; }
    </style>
</head>
<body>
<div id="wrapper">
    <div id="content-wrapper">
        <?php require('top_navbar.php'); ?>
        <div class="index-content container-main">

            <!-- Статистика администратора -->
            <div class="admin-stat-cards">
                <div class="admin-stat-card">
                    <div class="admin-stat-label"><i class="fas fa-users" style="color:#4e73df;margin-right:5px;"></i>Всего пользователей</div>
                    <div class="admin-stat-val"><?php echo count($allUsers); ?></div>
                </div>
                <?php
                $totalFunds    = 0;
                $totalAccounts = 0;
                $totalCards    = 0;
                foreach ($allUsers as $u) {
                    $totalFunds    += (float)$u['Balance'];
                    $totalAccounts += 1 + count($u['Cards']);
                    $totalCards    += count($u['Cards']);
                    foreach ($u['Cards'] as $cd) { $totalFunds += (float)$cd['Balance']; }
                }
                ?>
                <div class="admin-stat-card">
                    <div class="admin-stat-label"><i class="fas fa-credit-card" style="color:#1cc88a;margin-right:5px;"></i>Всего карт</div>
                    <div class="admin-stat-val"><?php echo $totalCards; ?></div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-label"><i class="fas fa-wallet" style="color:#36b9cc;margin-right:5px;"></i>Всего счетов</div>
                    <div class="admin-stat-val"><?php echo $totalAccounts; ?></div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-label"><i class="fas fa-dollar-sign" style="color:#f6c23e;margin-right:5px;"></i>Всего средств</div>
                    <div class="admin-stat-val"><?php echo number_format($totalFunds, 0); ?></div>
                </div>
            </div>

            <!-- Список пользователей -->
            <div class="users-section">
                <h6><i class="fas fa-users" style="color:#4e73df;margin-right:7px;"></i>Все пользователи</h6>
                <?php foreach ($allUsers as $u): ?>
                <div class="user-card">
                    <div class="user-card-header">
                        <div>
                            <div class="user-name"><?php echo htmlspecialchars($u['Name']); ?></div>
                            <div class="user-email"><?php echo htmlspecialchars($u['Email']); ?></div>
                        </div>
                        <div class="user-balance">Осн. счёт: <?php echo number_format((float)$u['Balance'], 0); ?></div>
                    </div>
                    <div>
                        <div class="acc-chip-label">Основной счёт</div>
                        <div class="user-accounts-list" style="margin-bottom:8px;">
                            <span class="user-acc-chip"><?php echo formatAccountNo($u['AccNo']); ?></span>
                        </div>
                        <div class="acc-chip-label">Карты пользователя</div>
                        <div class="user-accounts-list">
                            <?php if (empty($u['Cards'])): ?>
                            <span class="no-user-cards">Карты не добавлены</span>
                            <?php else: ?>
                                <?php foreach ($u['Cards'] as $cd): $cb = cardBrandInfo($cd['CardNumber']); ?>
                                <span class="user-acc-chip sub">
                                    <?php if (!empty($cb['bankIcon'])): ?><img src="./img/banks/<?php echo $cb['bankIcon']; ?>" alt="" title="<?php echo htmlspecialchars($cb['bankName']); ?>"><?php endif; ?>
                                    <img src="./img/banks/<?php echo $cb['systemIcon']; ?>" alt="" title="<?php echo htmlspecialchars($cb['systemName']); ?>">
                                    <?php echo fmtCardNo($cd['CardNumber']); ?> · <?php echo number_format((float)$cd['Balance'], 0); ?>
                                </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</div>
<?php require('bottom_nav.php'); ?>
</body>
</html>
<?php
    exit;
}

// ══════════════════════════════════════════
// ГЛАВНАЯ СТРАНИЦА ПОЛЬЗОВАТЕЛЯ
// ══════════════════════════════════════════
require('../../scripts/get_balance.php');
require('../../scripts/get_userinfo.php');
require('../../scripts/get_analytics.php');

$primaryAccNo = $_SESSION['AccNo'];
$cardError = '';

// ── Добавление новой карты (16 цифр, срок MM/YYYY, CVV) ──
if (isset($_POST['add_card'])) {
    $cardNumber = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $expMonth   = (int)($_POST['exp_month'] ?? 0);
    $expYear    = (int)($_POST['exp_year'] ?? 0);
    $cvv        = preg_replace('/\D/', '', $_POST['cvv'] ?? '');
    $brand      = cardBrandInfo($cardNumber);

    if (strlen($cardNumber) !== 16) {
        $cardError = 'Номер карты должен содержать 16 цифр';
    } elseif ($expMonth < 1 || $expMonth > 12) {
        $cardError = 'Неверный месяц срока действия';
    } elseif ($expYear < (int)date('Y') || ($expYear == (int)date('Y') && $expMonth < (int)date('n'))) {
        $cardError = 'Срок действия карты истёк';
    } elseif ($brand['needCvv'] && (strlen($cvv) < 3 || strlen($cvv) > 4)) {
        $cardError = 'CVV должен содержать 3 цифры';
    } else {
        if (!$brand['needCvv']) { $cvv = ''; } // Uzcard / Humo — CVV не используется
        $cn  = mysqli_real_escape_string($conn, $cardNumber);
        $chk = mysqli_query($conn, "SELECT id FROM cards WHERE CardNumber = '$cn'");
        if (mysqli_num_rows($chk) > 0) {
            $cardError = 'Такая карта уже добавлена';
        } else {
            $cv = mysqli_real_escape_string($conn, $cvv);
            mysqli_query($conn, "INSERT INTO cards (OwnerAccNo, CardNumber, ExpMonth, ExpYear, CVV, Balance)
                                 VALUES ('$primaryAccNo', '$cn', '$expMonth', '$expYear', '$cv', 0.00)");
            header('Location: index.php?msg=Карта успешно добавлена');
            exit;
        }
    }
}

// Список карт пользователя
$cards = [];
$cres = mysqli_query($conn, "SELECT * FROM cards WHERE OwnerAccNo = '$primaryAccNo' ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($cres)) { $cards[] = $row; }

$showWelcome = true;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../../assets/img/pay.png" type="image/x-icon">
    <title>Главная — ohnePay</title>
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
        .cards-section { background:#fff; border-radius:12px; box-shadow:0 2px 15px rgba(0,0,0,.07); padding:20px 20px 16px; margin-bottom:24px; }
        .cards-section-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px; }
        .cards-section-header h6 { font-size:1rem; font-weight:700; color:#555; margin:0; }
        .cards-grid { display:flex; flex-wrap:wrap; gap:16px; }
        .bank-card { position:relative; width:300px; max-width:100%; min-height:175px; border-radius:16px; padding:20px; color:#fff; display:flex; flex-direction:column; justify-content:space-between; box-shadow:0 6px 18px rgba(0,0,0,.18); overflow:hidden; }
        .bank-card::after { content:''; position:absolute; right:-40px; top:-40px; width:140px; height:140px; background:rgba(255,255,255,.12); border-radius:50%; }
        .bank-card.primary { background:linear-gradient(135deg,#2b3a8f 0%,#1a237e 100%); }
        .bank-card.c0 { background:linear-gradient(135deg,#4e73df 0%,#224abe 100%); }
        .bank-card.c1 { background:linear-gradient(135deg,#1cc88a 0%,#13855c 100%); }
        .bank-card.c2 { background:linear-gradient(135deg,#36b9cc 0%,#258391 100%); }
        .bank-card.c3 { background:linear-gradient(135deg,#f6c23e 0%,#dda20a 100%); }
        .bank-card.c4 { background:linear-gradient(135deg,#6f42c1 0%,#4b2c8f 100%); }
        .bank-card.c5 { background:linear-gradient(135deg,#e74a3b 0%,#c0392b 100%); }
        .bank-card .bc-top { display:flex; justify-content:space-between; align-items:center; z-index:1; }
        .bank-card .bc-chip { width:38px; height:28px; background:linear-gradient(135deg,#e9d9a0,#c9a24b); border-radius:6px; }
        .bank-card .bc-tag { font-size:.72rem; font-weight:700; opacity:.9; z-index:1; }
        .bank-card .bc-number { font-family:'Courier New',monospace; font-size:1.15rem; letter-spacing:.08em; z-index:1; }
        .bank-card .bc-bottom { display:flex; justify-content:space-between; align-items:flex-end; z-index:1; }
        .bank-card .bc-label { font-size:.62rem; opacity:.8; text-transform:uppercase; letter-spacing:.05em; }
        .bank-card .bc-balance { font-size:1.25rem; font-weight:800; }
        .bank-card .bc-exp { font-size:.85rem; font-weight:600; }
        .add-card-btn { display:inline-flex; align-items:center; gap:7px; background:#4e73df; color:#fff; border:none; border-radius:8px; padding:9px 18px; font-size:.85rem; font-weight:700; cursor:pointer; transition:background .2s; }
        .add-card-btn:hover { background:#224abe; }
        .cards-hint { color:#999; font-size:.82rem; margin-top:14px; }
        .flash-msg { background:#e8f0fe; color:#224abe; border:1px solid #c7d6fb; border-radius:8px; padding:9px 14px; font-size:.85rem; font-weight:600; margin-bottom:16px; }
        .flash-err { background:#fde8e6; color:#c0392b; border:1px solid #f5c6cb; border-radius:8px; padding:9px 14px; font-size:.85rem; font-weight:600; margin-bottom:16px; }
        .card-modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:2000; align-items:center; justify-content:center; }
        .card-modal-overlay.open { display:flex; }
        .card-modal { background:#fff; border-radius:12px; padding:26px; width:92%; max-width:380px; box-shadow:0 8px 40px rgba(0,0,0,.2); }
        .card-modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
        .card-modal-header h5 { font-size:1rem; font-weight:700; color:#333; margin:0; }
        .card-modal-close { background:none; border:none; font-size:1.4rem; color:#aaa; cursor:pointer; }
        .cm-group { margin-bottom:14px; }
        .cm-group label { display:block; font-size:.8rem; font-weight:700; color:#555; margin-bottom:5px; }
        .cm-group input, .cm-group select { width:100%; padding:10px 12px; border:1px solid #d1d3e2; border-radius:7px; font-size:.92rem; background:#fafbff; outline:none; }
        .cm-group input:focus, .cm-group select:focus { border-color:#4e73df; }
        .cm-row { display:flex; gap:10px; }
        .cm-row .cm-group { flex:1; }
        .cm-submit { width:100%; padding:11px; background:#4e73df; color:#fff; border:none; border-radius:7px; font-size:.95rem; font-weight:700; cursor:pointer; }
        .cm-submit:hover { background:#224abe; }
        /* ── Иконки платёжной системы и банка ── */
        .bc-brand-icons { display:flex; align-items:center; gap:6px; z-index:1; }
        .bc-brand-icons img { height:26px; max-width:46px; object-fit:contain; background:#fff; border-radius:5px; padding:2px 4px; box-shadow:0 1px 4px rgba(0,0,0,.25); }
        .bc-bankname { font-size:.66rem; font-weight:700; opacity:.92; z-index:1; margin-top:2px; letter-spacing:.02em; }
        .cm-brand-preview { display:none; align-items:center; gap:8px; margin-top:8px; padding:7px 10px; background:#f4f7ff; border:1px solid #dfe6fb; border-radius:8px; }
        .cm-brand-preview.show { display:flex; }
        .cm-brand-preview img { height:28px; max-width:52px; object-fit:contain; background:#fff; border-radius:5px; padding:2px 4px; border:1px solid #e6e9f4; }
        .cm-brand-label { font-size:.8rem; font-weight:700; color:#3a4a8c; }
        .cm-cvv-group.hidden { display:none; }
    </style>
</head>
<body>
<div id="wrapper">
    <div id="content-wrapper">
        <?php require('top_navbar.php'); ?>
        <div class="index-content container-main">

            <?php if (!empty($error)): ?>
                <div class="flash-msg"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if (!empty($cardError)): ?>
                <div class="flash-err"><?php echo htmlspecialchars($cardError); ?></div>
            <?php endif; ?>

            <div class="income-inf-row row">
                <div class="col-income">
                    <div class="card"><div class="card-body">
                        <div class="card-text">
                            <div class="card-span"><span style="color:rgb(78,115,223);">Баланс (Основной счёт)</span></div>
                            <div class="card-price"><span><?php echo $balance; ?></span></div>
                        </div>
                        <div class="card-icon"><i class="fas fa-dollar-sign fa-2x text-gray-300"></i></div>
                    </div></div>
                </div>
                <div class="col-income">
                    <div class="card"><div class="card-body">
                        <div class="card-text">
                            <div class="card-span"><span style="color:rgb(28,200,138);">Доходы</span></div>
                            <div class="card-price"><span><?php echo $totalCredit; ?></span></div>
                        </div>
                        <div class="card-icon"><i class="fas fa-money-bill fa-2x text-gray-300"></i></div>
                    </div></div>
                </div>
                <div class="col-income">
                    <div class="card"><div class="card-body">
                        <div class="card-text">
                            <div class="card-span"><span style="color:red;">Расходы</span></div>
                            <div class="card-price"><span><?php echo $totalDebit; ?></span></div>
                        </div>
                        <div class="card-icon"><i class="fas fa-exchange-alt fa-2x text-gray-300"></i></div>
                    </div></div>
                </div>
            </div>

            <!-- Мои карты -->
            <div class="cards-section">
                <div class="cards-section-header">
                    <h6><i class="fas fa-credit-card" style="color:#4e73df;margin-right:7px;"></i>Мои счета и карты</h6>
                    <button class="add-card-btn" id="openCardModal" type="button">
                        <i class="fas fa-plus"></i> Добавить карту
                    </button>
                </div>

                <div class="cards-grid">
                    <!-- Основной счёт (выдаётся при регистрации) -->
                    <div class="bank-card primary">
                        <div class="bc-top">
                            <div class="bc-chip"></div>
                            <span class="bc-tag">ОСНОВНОЙ СЧЁТ</span>
                        </div>
                        <div class="bc-number"><?php echo formatAccountNo($primaryAccNo); ?></div>
                        <div class="bc-bottom">
                            <div>
                                <div class="bc-label">Баланс</div>
                                <div class="bc-balance"><?php echo number_format((float)$balance, 2); ?></div>
                            </div>
                            <div style="text-align:right;">
                                <div class="bc-label">Тип</div>
                                <div class="bc-exp">Основной</div>
                            </div>
                        </div>
                    </div>

                    <!-- Добавленные карты -->
                    <?php foreach ($cards as $i => $card):
                        $cls = 'c' . ($i % 6);
                        $expM = str_pad((string)$card['ExpMonth'], 2, '0', STR_PAD_LEFT);
                        $expY = substr((string)$card['ExpYear'], -2);
                        $brand = cardBrandInfo($card['CardNumber']);
                    ?>
                    <div class="bank-card <?php echo $cls; ?>">
                        <div class="bc-top">
                            <div class="bc-chip"></div>
                            <div class="bc-brand-icons">
                                <?php if (!empty($brand['bankIcon'])): ?>
                                <img src="./img/banks/<?php echo $brand['bankIcon']; ?>" alt="<?php echo htmlspecialchars($brand['bankName']); ?>" title="<?php echo htmlspecialchars($brand['bankName']); ?>">
                                <?php endif; ?>
                                <img src="./img/banks/<?php echo $brand['systemIcon']; ?>" alt="<?php echo htmlspecialchars($brand['systemName']); ?>" title="<?php echo htmlspecialchars($brand['systemName']); ?>">
                            </div>
                        </div>
                        <div>
                            <div class="bc-number"><?php echo fmtCardNo($card['CardNumber']); ?></div>
                            <?php if (!empty($brand['bankName'])): ?>
                            <div class="bc-bankname"><?php echo htmlspecialchars($brand['bankName']); ?> · <?php echo $brand['systemName']; ?></div>
                            <?php elseif ($brand['system'] !== 'other'): ?>
                            <div class="bc-bankname"><?php echo $brand['systemName']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="bc-bottom">
                            <div>
                                <div class="bc-label">Баланс</div>
                                <div class="bc-balance"><?php echo number_format((float)$card['Balance'], 2); ?></div>
                            </div>
                            <div style="text-align:right;">
                                <div class="bc-label">Срок</div>
                                <div class="bc-exp"><?php echo $expM . '/' . $expY; ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($cards)): ?>
                <div class="cards-hint">Добавьте свою карту, чтобы хранить средства отдельно. Переводить деньги между счётом и картами можно на странице «Перевод».</div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- Модальное окно добавления карты -->
<div class="card-modal-overlay" id="cardModal">
    <div class="card-modal">
        <div class="card-modal-header">
            <h5><i class="fas fa-credit-card" style="color:#4e73df;margin-right:6px;"></i>Добавить карту</h5>
            <button class="card-modal-close" id="closeCardModal" type="button">&times;</button>
        </div>
        <form method="POST" id="addCardForm">
            <div class="cm-group">
                <label>Номер карты</label>
                <input type="text" name="card_number" id="cardNumberInput" inputmode="numeric"
                       placeholder="0000 0000 0000 0000" maxlength="19" autocomplete="off" required>
                <div class="cm-brand-preview" id="brandPreview">
                    <img id="brandBankIcon" src="" alt="" style="display:none;">
                    <img id="brandSystemIcon" src="" alt="">
                    <span class="cm-brand-label" id="brandLabel"></span>
                </div>
            </div>
            <div class="cm-row">
                <div class="cm-group">
                    <label>Месяц</label>
                    <select name="exp_month" required>
                        <option value="">ММ</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>"><?php echo str_pad((string)$m, 2, '0', STR_PAD_LEFT); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="cm-group">
                    <label>Год</label>
                    <select name="exp_year" required>
                        <option value="">ГГГГ</option>
                        <?php $y0 = (int)date('Y'); for ($y = $y0; $y <= $y0 + 10; $y++): ?>
                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="cm-group cm-cvv-group" id="cvvGroup" style="max-width:110px;">
                    <label>CVV</label>
                    <input type="password" name="cvv" id="cvvInput" inputmode="numeric" placeholder="123" maxlength="4" autocomplete="off" required>
                </div>
            </div>
            <button class="cm-submit" type="submit" name="add_card">
                <i class="fas fa-plus" style="margin-right:6px;"></i>Добавить карту
            </button>
        </form>
    </div>
</div>

<?php require('bottom_nav.php'); ?>
<script>
(function () {
    var modal   = document.getElementById('cardModal');
    var openBtn = document.getElementById('openCardModal');
    var closeBtn= document.getElementById('closeCardModal');
    if (openBtn)  openBtn.addEventListener('click', function () { modal.classList.add('open'); });
    if (closeBtn) closeBtn.addEventListener('click', function () { modal.classList.remove('open'); });
    if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('open'); });

    // ── Справочник банков-эмитентов (Uzcard / Humo) из PHP ──
    var BANKS = <?php echo cardBrandJsMap(); ?>;
    var ICON_PATH = './img/banks/';

    var preview    = document.getElementById('brandPreview');
    var bankImg    = document.getElementById('brandBankIcon');
    var sysImg     = document.getElementById('brandSystemIcon');
    var brandLabel = document.getElementById('brandLabel');
    var cvvGroup   = document.getElementById('cvvGroup');
    var cvvInput   = document.getElementById('cvvInput');

    function detectBrand(raw) {
        var info = { system:'other', systemName:'', systemIcon:'generic.svg', bankName:null, bankIcon:null, needCvv:true };
        if (raw.indexOf('8600') === 0) {
            info.system = 'uzcard'; info.systemName = 'Uzcard'; info.systemIcon = 'uzcard.png'; info.needCvv = false;
            var c = raw.substring(4, 6);
            if (c.length === 2 && BANKS.uzcard[c]) { info.bankName = BANKS.uzcard[c].name; info.bankIcon = BANKS.uzcard[c].icon; }
        } else if (raw.indexOf('9860') === 0) {
            info.system = 'humo'; info.systemName = 'Humo'; info.systemIcon = 'humo.png'; info.needCvv = false;
            var c2 = raw.substring(4, 6);
            if (c2.length === 2 && BANKS.humo[c2]) { info.bankName = BANKS.humo[c2].name; info.bankIcon = BANKS.humo[c2].icon; }
        } else if (raw.charAt(0) === '4') {
            info.system = 'visa'; info.systemName = 'Visa'; info.systemIcon = 'visa.svg'; info.needCvv = true;
        } else if (raw.charAt(0) === '5') {
            info.system = 'mastercard'; info.systemName = 'Mastercard'; info.systemIcon = 'mastercard.svg'; info.needCvv = true;
        }
        return info;
    }

    function applyBrand(raw) {
        if (raw.length < 1) {
            preview.classList.remove('show');
            cvvGroup.classList.remove('hidden');
            cvvInput.required = true;
            return;
        }
        var info = detectBrand(raw);

        // Иконка платёжной системы
        sysImg.src = ICON_PATH + info.systemIcon;
        sysImg.alt = info.systemName || 'Карта';

        // Иконка банка-эмитента (Uzcard / Humo)
        if (info.bankIcon) {
            bankImg.src = ICON_PATH + info.bankIcon;
            bankImg.alt = info.bankName;
            bankImg.style.display = '';
        } else {
            bankImg.style.display = 'none';
            bankImg.src = '';
        }

        // Подпись
        if (info.bankName)        brandLabel.textContent = info.bankName + ' · ' + info.systemName;
        else if (info.systemName) brandLabel.textContent = info.systemName;
        else                      brandLabel.textContent = 'Платёжная карта';

        preview.classList.add('show');

        // CVV: скрыт для Uzcard / Humo, показан для Visa и остальных
        if (info.needCvv) {
            cvvGroup.classList.remove('hidden');
            cvvInput.required = true;
        } else {
            cvvGroup.classList.add('hidden');
            cvvInput.required = false;
            cvvInput.value = '';
        }
    }

    var cni = document.getElementById('cardNumberInput');
    if (cni) {
        cni.addEventListener('input', function () {
            var raw = this.value.replace(/\D/g, '').substring(0, 16);
            this.value = raw.replace(/(.{4})/g, '$1 ').trim();
            applyBrand(raw);
        });
    }

    <?php if (!empty($cardError)): ?>
    if (modal) modal.classList.add('open');
    if (cni) applyBrand(cni.value.replace(/\D/g, ''));
    <?php endif; ?>
})();
</script>
</body>
</html>

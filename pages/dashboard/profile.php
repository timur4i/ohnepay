<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../login.php?msg=Пожалуйста, войдите в систему');
    exit;
}
require('../../configs/db.php');
require('admin_check.php');

if (!$isAdmin) {
    require('../../scripts/get_userinfo.php');
    require('pp_check.php');
}

$error = '';
if (isset($_GET['msg'])) { $error = $_GET['msg']; }

if ($isAdmin) {
    $pp      = '../../pages/dashboard/img/pp_default.jpg';
    $name    = $_SESSION['AdminName']  ?? 'Администратор';
    $email   = $_SESSION['AdminEmail'] ?? '';
    $address = '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../../assets/img/pay.png" type="image/x-icon">
    <title>Профиль — ohnePay</title>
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
        /* ── Двухколоночная сетка: слева Настройки, справа Счёт ── */
        .profile-grid { display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap; }
        .pg-settings { flex:1.5; min-width:320px; }
        .pg-account  { flex:1;   min-width:280px; }
        .pg-card { background:#fff; border-radius:12px; box-shadow:0 2px 15px rgba(0,0,0,.07); overflow:hidden; }
        .pg-head { padding:16px 20px; border-bottom:1px solid #eef0f6; }
        .pg-head h6 { margin:0; font-size:.95rem; font-weight:700; color:#555; }
        .pg-body { padding:20px; }
        .acc-photo-wrap { text-align:center; margin-bottom:18px; }
        .acc-photo-wrap img { width:110px; height:110px; border-radius:50%; object-fit:cover; border:3px solid #e3e6f0; }
        .acc-photo-wrap .acc-photo-name { font-weight:800; color:#333; font-size:1rem; margin-top:10px; }
        .acc-photo-wrap .acc-photo-sub { color:#999; font-size:.78rem; }
        .logout-section { margin-top:24px; padding:18px; background:#fff5f5; border-radius:10px; border:1px solid #fdd; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
        .logout-section p { color:#555; font-size:.9rem; margin:0; }
        .logout-btn { display:inline-flex; align-items:center; gap:8px; background:#e74a3b; color:#fff; padding:9px 20px; border-radius:7px; font-size:.9rem; font-weight:700; text-decoration:none; transition:background .2s; }
        .logout-btn:hover { background:#c0392b; color:#fff; }
        .admin-profile-badge { display:inline-flex; align-items:center; gap:6px; background:linear-gradient(135deg,#e74a3b,#c0392b); color:#fff; border-radius:20px; padding:5px 16px; font-size:.85rem; font-weight:700; margin-top:8px; }
        @media (max-width: 700px) { .profile-grid { flex-direction:column-reverse; } .pg-settings, .pg-account { width:100%; } }
    </style>
</head>
<body>
<div id="wrapper">
    <div id="content-wrapper">
        <?php require('top_navbar.php'); ?>
        <div class="index-content container-main">
            <div class="dashboard-header d-flex justify-between">
                <h3>Профиль</h3>
            </div>

            <!-- ════ Слева: Настройки · Справа: Счёт (с фото профиля) ════ -->
            <div class="profile-grid">

                <!-- ─── НАСТРОЙКИ (слева) ─── -->
                <div class="pg-settings">
                    <div class="pg-card">
                        <div class="pg-head">
                            <h6><i class="fas fa-cog" style="margin-right:6px;color:#4e73df;"></i>Настройки</h6>
                        </div>
                        <div class="pg-body">
                            <?php if (!$isAdmin): ?>
                            <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px;">
                                <img id="profilePic" src="<?php echo $pp; ?>" alt="Фото профиля"
                                    style="width:60px;height:60px;border-radius:50%;object-fit:cover;border:2px solid #e3e6f0;">
                                <div>
                                    <input type="file" id="fileInput" style="display:none;" accept="image/*">
                                    <button class="button-profile" type="button" onclick="document.getElementById('fileInput').click();">
                                        <svg class="btn-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                        Изменить фото
                                    </button>
                                </div>
                            </div>
                            <form action="../../scripts/change_accinfo.php" method="POST">
                                <div class="form-row d-flex justify-between">
                                    <div class="form-row-col d-flex flex-direction-column">
                                        <label class="form-label"><strong>Имя</strong></label>
                                        <input class="form-control-prof" type="text" value="<?php echo htmlspecialchars($name); ?>" name="name">
                                    </div>
                                    <div class="form-row-col d-flex flex-direction-column">
                                        <label class="form-label"><strong>Email адрес</strong></label>
                                        <input class="form-control-prof" type="email" value="<?php echo htmlspecialchars($email); ?>" name="email">
                                    </div>
                                </div>
                                <div class="form-row d-flex justify-between">
                                    <div class="form-row-col d-flex flex-direction-column" style="margin-bottom:10px;">
                                        <label class="form-label"><strong>Адрес</strong></label>
                                        <input class="form-control-prof" type="text" value="<?php echo htmlspecialchars($address); ?>" name="address">
                                    </div>
                                </div>
                                <small style="text-align:left;margin-bottom:10px;" id="error-code" class="error-font"><?php echo $error; ?></small>
                                <div class="form-row">
                                    <div class="form-row-button">
                                        <button class="button-profile" type="submit" name="change">
                                            <svg class="btn-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                            Сохранить
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <?php else: ?>
                            <p class="form-label" style="color:#888;">Настройки профиля администратора управляются системой.</p>
                            <?php endif; ?>

                            <div class="logout-section">
                                <p><strong>Выход</strong> из аккаунта на этом устройстве.</p>
                                <a href="../../scripts/logout.php" class="logout-btn">
                                    <i class="fas fa-sign-out-alt"></i> Выйти
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ─── СЧЁТ (справа, с фото профиля) ─── -->
                <div class="pg-account">
                    <div class="pg-card">
                        <div class="pg-head">
                            <h6><i class="fas fa-shield-alt" style="margin-right:6px;color:#1cc88a;"></i>Счёт</h6>
                        </div>
                        <div class="pg-body">
                            <div class="acc-photo-wrap">
                                <img id="profilePicDisplay" src="<?php echo $pp; ?>" alt="Фото профиля">
                                <div class="acc-photo-name"><?php echo htmlspecialchars($name); ?></div>
                                <div class="acc-photo-sub">ohnePay</div>
                                <?php if ($isAdmin): ?>
                                <div><span class="admin-profile-badge"><i class="fas fa-shield-alt"></i> Администратор</span></div>
                                <?php endif; ?>
                            </div>
                            <p class="form-label"><strong>Тип счёта:</strong><br>
                                <span class="form-label"><?php echo $isAdmin ? 'Администратор' : 'Пользовательский'; ?></span>
                            </p>
                            <p class="form-label"><strong>Банк:</strong><br><span class="form-label">ohnePay</span></p>
                            <?php if (!$isAdmin && $address !== ''): ?>
                            <p class="form-label"><strong>Адрес:</strong><br><span class="form-label"><?php echo htmlspecialchars($address); ?></span></p>
                            <?php endif; ?>
                            <p class="form-label"><strong>Email:</strong><br><span class="form-label"><?php echo htmlspecialchars($email); ?></span></p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<?php require('bottom_nav.php'); ?>
<?php if (!$isAdmin): ?><script src="../../assets/js/file_handle.js"></script><?php endif; ?>
</body>
</html>

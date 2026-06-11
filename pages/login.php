<?php
session_start();
if (isset($_SESSION['AccNo'])) {
    header('Location: ../pages/dashboard/index.php');
    exit;
}
$error = '';
if (isset($_GET['msg'])) {
    $error = $_GET['msg'];
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ohnePay — Вход</title>
    <link rel="icon" href="../assets/img/pay.png" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/logres.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <style>
        .gmail-btn { display:flex;align-items:center;justify-content:center;gap:10px;width:100%;border:1.5px solid #656ED3 !important;background-color:#fff !important;color:#1A1A1A !important;font-weight:600;padding:10px 16px;border-radius:12px;transition:background .2s;cursor:pointer; }
        .gmail-btn:hover { background-color:#EBEFFF !important; }
        .gmail-icon { width:22px;height:22px;flex-shrink:0; }
        .elevatedButton { display:flex;align-items:center;justify-content:center;gap:8px; }
        .btn-icon { width:18px;height:18px; }
        .divider-or { display:flex;align-items:center;gap:10px;color:#888;font-size:13px;margin:16px 0; }
        .divider-or::before,.divider-or::after { content:'';flex:1;height:1px;background:#d0d4f7; }
    </style>
</head>

<body class="body-color body-whole">

    <div class="position-absolute start-0 m-0 p-0"><img src="../assets/img/login-top-left.png" alt=""></div>

    <div class="container">
        <div class="row">
            <div class="col-lg-6 d-flex align-items-center justify-content-center" style="height:100vh;">
                <div class="col-7">
                    <div class="text-center mb-5 d-block d-lg-none">
                        <a href="home.php"><img src="../assets/img/logo.png" height="80px" class="zoom-on-hover" alt="logo"></a>
                    </div>
                    <div class="col-md-12 fw-bold mb-5 text-center login-header">Добро пожаловать в ohnePay!</div>

                    <form action="../scripts/login_auth.php" method="POST">
                        <div class="mb-2">
                            <label for="email" class="form-label text-black login-label">Gmail адрес</label>
                            <div style="position:relative;">
                                <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none;">
                                    <svg class="gmail-icon" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect width="48" height="48" rx="8" fill="#fff"/>
                                        <path d="M8 14L24 26L40 14" stroke="#EA4335" stroke-width="2.5" stroke-linecap="round"/>
                                        <rect x="8" y="13" width="32" height="22" rx="3" stroke="#4285F4" stroke-width="2.5" fill="none"/>
                                        <path d="M8 13L24 26L40 13" fill="#EA4335"/>
                                    </svg>
                                </span>
                                <input type="email" class="form-control rounded-4 textfield" id="email"
                                    name="email" placeholder="yourname@gmail.com" style="padding-left:44px;">
                            </div>
                            <small id="error-email" class="text-danger error-font"></small>
                        </div>
                        <div class="mb-5 password-field">
                            <label for="password" class="form-label text-black login-label">Пароль</label>
                            <input type="password" class="form-control rounded-4 textfield" id="password" name="password">
                            <img src="../assets/img/eye-open.png" class="password-icon" id="eye-login">
                            <small id="error-password" class="mt-1 text-danger error-font"><?php echo $error ?></small>
                        </div>
                        <div class="text-center">
                            <button type="submit" name="submit" class="btn btn-primary rounded-4 mb-4 elevatedButton">
                                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                                    <polyline points="10 17 15 12 10 7"/>
                                    <line x1="15" y1="12" x2="3" y2="12"/>
                                </svg>
                                Войти через Gmail
                            </button>
                        </div>
                    </form>

                    <p class="mt-4 login-label text-center">Нет аккаунта? <a href="register.php" class="no-underline">Зарегистрироваться</a></p>

                    <div class="container mt-4">
                        <div class="row justify-content-center">
                            <div class="col-auto"><a href="https://www.facebook.com/profile.php?id=100078208005148"><img src="../assets/img/fb-icon.png" height="24px" class="zoom-on-hover" alt="facebook"></a></div>
                            <div class="col-auto"><a href="https://instagram.com/zoroezplorer04"><img src="../assets/img/instagram.png" height="24px" class="zoom-on-hover" alt="instagram"></a></div>
                            <div class="col-auto"><a href="https://t.me/zoroexplore"><img src="../assets/img/tel-icon.png" height="24px" class="zoom-on-hover" alt="telegram"></a></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 align-items-center justify-content-center pb-5 d-none d-lg-flex" style="height:100vh;background-position:right;">
                <div class="login-block"></div>
            </div>
        </div>
    </div>

    <div class="position-absolute fixed-bottom m-0 p-0"><img src="../assets/img/login-btm-left.png" alt=""></div>

    <script src="../assets/js/login.js"></script>
    <script src="../assets/js/bootstrap.min.js"></script>
    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const email    = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value.trim();
            let valid = true;
            const emailErr = document.getElementById('error-email');
            const passErr  = document.getElementById('error-password');

            if (!email) {
                emailErr.textContent = 'Введите Gmail адрес.';
                valid = false;
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                emailErr.textContent = 'Введите корректный email адрес.';
                valid = false;
            } else {
                emailErr.textContent = '';
            }
            if (!password) {
                passErr.textContent = 'Введите пароль.';
                valid = false;
            } else {
                passErr.textContent = '';
            }
            if (!valid) e.preventDefault();
        });
    </script>
</body>

</html>

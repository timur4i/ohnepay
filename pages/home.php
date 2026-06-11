<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ohnePay</title>
    <link rel="icon" href="../assets/img/pay.png" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,500;0,700;1,400&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300..800;1,300..800&family=Poppins:wght@400;700&family=Volkhov:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <style>
        .hero-wrapper {
            min-height: 88vh;
            display: flex;
            align-items: stretch;
            position: relative;
            overflow: hidden;
        }
        .hero-bg-left {
            position: absolute;
            top: 0; left: 0;
            width: 48%;
            height: 100%;
            background: url('../assets/img/c6235.png') center center / cover no-repeat;
            border-radius: 0 32px 32px 0;
            z-index: 0;
        }
        .hero-content-right {
            margin-left: 50%;
            width: 50%;
            display: flex;
            align-items: center;
            padding: 48px 40px 48px 32px;
            position: relative;
            z-index: 1;
        }
        @media (max-width: 768px) {
            .hero-bg-left {
                position: relative;
                width: 100%;
                height: 260px;
                border-radius: 0 0 24px 24px;
            }
            .hero-content-right {
                margin-left: 0;
                width: 100%;
                padding: 32px 20px;
            }
            .hero-wrapper { flex-direction: column; min-height: auto; }
        }
    </style>
</head>

<body class="body-whole">

    <img src="../assets/img/home-decor.png" class="bank-decor">

    <!-- Навигационная панель -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent pb-5">
        <div class="container">
            <a class="navbar-brand nav-logo" href="#">
                <img src="../assets/img/pay.png" alt="ohnePay Logo" width="48" style="border-radius:11px;vertical-align:middle;">
                <span style="color:#1a237e;font-weight:800;font-size:1.25rem;margin-left:9px;vertical-align:middle;font-family:'Poppins',sans-serif;">ohne<span style="color:#1565C0;">Pay</span></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Переключить навигацию">
                <span class=""><i class="fas fa-bars fa-sm"></i></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link text-dark nav-change-color" href="#about">О нас</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-dark nav-change-color" href="../pages/login.php">Войти</a>
                    </li>
                    <li class="nav-item">
                        <div class="nav-signup-container">
                            <div class="nav-signup">
                                <a href="../pages/register.php" class="no-underline">Регистрация</a>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Главный баннер -->
    <section class="hero-wrapper">
        <div class="hero-bg-left"></div>
        <div class="hero-content-right">
            <div>
                <a href="register.php"><button class="btn btn-primary border-0 bank-btn">Начать</button></a>
            </div>
        </div>
    </section>
    <div style="height: 100px;"></div>

    <!-- Подвал -->
    <footer id="contact">
        <div class="container pt-5 pb-3">
            <div class="row justify-content-end">
                <div class="col-lg-3" id="about">
                    <h5>О нас</h5>
                    <p>ohnePay создан студентом ФГТУ Эсановым Бекмуродом в качестве дипломного проекта.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="../assets/js/bootstrap.min.js"></script>
</body>

</html>

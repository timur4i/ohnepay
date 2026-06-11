<?php
// top_navbar.php — включается на каждой странице дашборда
$navIsAdmin = isset($_SESSION['IsAdmin']) && $_SESSION['IsAdmin'];
?>
<!--!Navbar Top-->
<div class="navbar-top d-flex" id="page-top">
    <div class="container-fluid d-flex navbar-left-slot">
        <?php if (isset($showWelcome) && $showWelcome): ?>
        <div class="navbar-welcome">Добро пожаловать, <?php echo htmlspecialchars($fName ?? ''); ?></div>
        <?php endif; ?>
    </div>
    <ul class="navbar-nav-ul d-flex">
        <?php if (!$navIsAdmin): ?>
        <li class="nav-item">
            <a class="nav-support-link nav-link" href="#" id="supportToggle" title="Поддержка">
                <i class="fas fa-headset fa-fw"></i>
            </a>
        </li>
        <li class="nav-item notific-span">
            <a class="dropdown-toggle nav-link" href="#"><i class="fas fa-bell fa-fw"></i></a>
        </li>
        <?php endif; ?>
        <div class="topbar-divider"></div>
        <li class="nav-item avatar-n">
            <a href="profile.php" style="text-decoration:none;display:flex;align-items:center;gap:8px;">
                <?php if (isset($_SESSION['IsAdmin']) && $_SESSION['IsAdmin']): ?>
                <span style="background:linear-gradient(135deg,#e74a3b,#c0392b);color:#fff;border-radius:12px;padding:2px 10px;font-size:.72rem;font-weight:700;margin-right:4px;">ADMIN</span>
                <?php endif; ?>
                <span class="avatar-text"><?php echo htmlspecialchars($name ?? ''); ?></span>
                <div class="avatar-nav" style="background-image: url(<?php echo $pp ?? ''; ?>);"></div>
            </a>
        </li>
    </ul>
</div>

<?php if (!$navIsAdmin): ?>
<!-- Модальное окно поддержки -->
<div class="support-modal-overlay" id="supportModal">
    <div class="support-modal">
        <button class="close-modal" id="closeSupport">&times;</button>
        <h5><i class="fas fa-headset" style="color:var(--primary);margin-right:6px;"></i>Поддержка</h5>
        <p class="support-sub">Напишите нам — мы ответим вам в ближайшее время.</p>
        <div id="supportFormArea">
            <form action="../../scripts/submit_support.php" method="POST" id="supportForm">
                <div class="support-form-group">
                    <label>Тема</label>
                    <select name="subject">
                        <option>Проблема с аккаунтом</option>
                        <option>Проблема с транзакцией</option>
                        <option>Техническая поддержка</option>
                        <option>Другое</option>
                    </select>
                </div>
                <div class="support-form-group">
                    <label>Сообщение</label>
                    <textarea name="message" placeholder="Опишите вашу проблему..."></textarea>
                </div>
                <button type="submit" class="support-send-btn">
                    <i class="fas fa-paper-plane" style="margin-right:6px;"></i>Отправить
                </button>
            </form>
        </div>
        <div class="support-success" id="supportSuccess">
            <i class="fas fa-check-circle fa-2x" style="margin-bottom:8px;"></i><br>
            Сообщение отправлено! Мы ответим на ваш email в ближайшее время.
        </div>
    </div>
</div>

<script>
(function() {
    var toggle  = document.getElementById('supportToggle');
    var modal   = document.getElementById('supportModal');
    var close   = document.getElementById('closeSupport');
    var form    = document.getElementById('supportForm');
    if (toggle && modal) {
        toggle.addEventListener('click', function(e) { e.preventDefault(); modal.classList.toggle('open'); });
        close.addEventListener('click', function() { modal.classList.remove('open'); });
        modal.addEventListener('click', function(e) { if (e.target === modal) modal.classList.remove('open'); });
        if (form) {
            form.addEventListener('submit', function(e) {
                var msg = form.querySelector('[name="message"]');
                if (msg && msg.value.trim() === '') { e.preventDefault(); msg.style.borderColor = 'red'; }
            });
        }
    }
})();
</script>
<?php endif; ?>

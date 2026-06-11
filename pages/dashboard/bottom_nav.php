<?php
$current_page = basename($_SERVER['PHP_SELF']);
$active_home  = ($current_page === 'index.php')        ? 'active' : '';
$active_trans = ($current_page === 'transfer.php')     ? 'active' : '';
$active_anal  = ($current_page === 'analytics.php')    ? 'active' : '';
$active_hist  = ($current_page === 'transactions.php') ? 'active' : '';
$active_prof  = ($current_page === 'profile.php')      ? 'active' : '';

$isAdminNav = isset($_SESSION['IsAdmin']) && $_SESSION['IsAdmin'] === true;
?>
<!-- Нижняя навигационная панель -->
<nav class="bottom-nav">
    <a href="index.php" class="bottom-nav-item <?php echo $active_home; ?>" title="Главная">
        <i class="fas fa-tachometer-alt"></i>
        <span>Главная</span>
    </a>
    <a href="transfer.php" class="bottom-nav-item <?php echo $active_trans; ?>" title="<?php echo $isAdminNav ? 'Пополнить' : 'Перевод'; ?>">
        <i class="fas fa-<?php echo $isAdminNav ? 'plus-circle' : 'paper-plane'; ?>"></i>
        <span><?php echo $isAdminNav ? 'Пополнить' : 'Перевод'; ?></span>
    </a>
    <?php if (!$isAdminNav): ?>
    <a href="analytics.php" class="bottom-nav-item <?php echo $active_anal; ?>" title="Аналитика">
        <i class="fas fa-chart-pie"></i>
        <span>Аналитика</span>
    </a>
    <?php endif; ?>
    <a href="transactions.php" class="bottom-nav-item <?php echo $active_hist; ?>" title="История">
        <i class="fas fa-history"></i>
        <span>История</span>
    </a>
    <a href="profile.php" class="bottom-nav-item <?php echo $active_prof; ?>" title="Профиль">
        <i class="fas fa-user-circle"></i>
        <span>Профиль</span>
    </a>
</nav>

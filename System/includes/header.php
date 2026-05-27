<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

$user = currentUser();
$unread = 0;
if (isLoggedIn()) {
    $unread = getUnreadCount($pdo, $user['id']);
}
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> - Trade Game Items</title>
    <link rel="stylesheet" href="/SYSTEM/assets/css/style.css">
    <link rel="preconnect" href="[fonts.googleapis.com](https://fonts.googleapis.com)">
    <link href="[fonts.googleapis.com](https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=Oxanium:wght@400;600;700;800&display=swap)" rel="stylesheet">
</head>
<body>

<div class="scanlines"></div>
<div class="noise"></div>

<nav class="navbar">
    <div class="nav-container">
        <a href="/SYSTEM/index.php" class="nav-logo">
            <div class="logo-icon"></div>
            <span class="logo-text">NIGHT<span class="accent">MARKET</span></span>
        </a>

        <ul class="nav-links">
            <li><a href="/SYSTEM/market.php" class="<?= $currentPage==='market.php'?'active':'' ?>">Market</a></li>
            <?php if (isLoggedIn()): ?>
                <li><a href="/SYSTEM/inventory.php" class="<?= $currentPage==='inventory.php'?'active':'' ?>">Inventory</a></li>
                <li><a href="/SYSTEM/listing.php" class="<?= $currentPage==='listing.php'?'active':'' ?>">My Listings</a></li>
                <?php if ($user['role'] === 'admin'): ?>
                    <li><a href="/SYSTEM/admin/" class="admin-link">Admin</a></li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>

        <div class="nav-actions">
            <?php if (isLoggedIn()): ?>
                <div class="balance-display">
                    <span class="balance-label">Balance</span>
                    <span class="balance-amount">PHP <?= number_format($user['balance'], 2) ?></span>
                </div>
                <div class="notif-wrapper">
                    <a href="/SYSTEM/notifications.php" class="notif-btn">
                        <div class="bell-icon"></div>
                        <?php if ($unread > 0): ?>
                            <span class="notif-badge"><?= $unread ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="user-menu">
                    <button class="user-trigger">
                        <img src="/SYSTEM/images/placeholder/avatar.jpg" alt="avatar" class="user-avatar">
                        <span><?= htmlspecialchars($user['username']) ?></span>
                    </button>
                    <div class="user-dropdown">
                        <a href="/SYSTEM/dashboard.php">Dashboard</a>
                        <a href="/SYSTEM/profile.php">Profile</a>
                        <a href="/SYSTEM/topup.php">Top Up</a>
                        <div class="dropdown-divider"></div>
                        <a href="/SYSTEM/logout.php" class="logout-link">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="/SYSTEM/login.php" class="btn btn-ghost">Login</a>
                <a href="/SYSTEM/register.php" class="btn btn-primary">Register</a>
            <?php endif; ?>
        </div>

        <button class="hamburger" id="hamburger">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>

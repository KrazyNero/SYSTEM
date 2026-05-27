<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

// Latest active listings
$stmt = $pdo->query("
    SELECT l.*, i.name, i.image, i.rarity, i.category, u.username as seller
    FROM listings l
    JOIN items i ON l.item_id = i.id
    JOIN users u ON l.seller_id = u.id
    WHERE l.status = 'active' AND l.expires_at > NOW()
    ORDER BY l.created_at DESC
    LIMIT 8
");
$featured = $stmt->fetchAll();

// Stats
$totalListings  = $pdo->query("SELECT COUNT(*) FROM listings WHERE status='active'")->fetchColumn();
$totalUsers     = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$completedDeals = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status='completed'")->fetchColumn();

include 'includes/header.php';
?>

<!-- Hero -->
<section class="hero">
    <img src="images/placeholder/banner.jpg" alt="Night Market Banner" class="hero-bg">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <p class="hero-eyebrow">Limited Time Offers</p>
        <h1 class="hero-title">
            THE NIGHT<br>
            <span class="line-red">MARKET</span><br>
            IS OPEN
        </h1>
        <p class="hero-subtitle">
            Trade exclusive in-game skins, cards, sprays, and buddies.
            Listings expire — act fast before they're gone.
        </p>
        <div class="hero-actions">
            <a href="market.php" class="btn btn-primary btn-lg">Browse Market</a>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-ghost btn-lg">Create Account</a>
            <?php else: ?>
                <a href="listing.php" class="btn btn-ghost btn-lg">List an Item</a>
            <?php endif; ?>
        </div>

        <div class="hero-stats">
            <div class="stat-item">
                <span class="stat-value"><?= number_format($totalListings) ?></span>
                <span class="stat-label">Active Listings</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?= number_format($totalUsers) ?></span>
                <span class="stat-label">Traders</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?= number_format($completedDeals) ?></span>
                <span class="stat-label">Deals Closed</span>
            </div>
        </div>
    </div>
</section>

<!-- Featured Listings -->
<div class="container page-content">

    <!-- Countdown Banner -->
    <div class="countdown-banner" id="countdown" data-end="<?= date('Y-m-d\TH:i:s', strtotime('+2 days')) ?>">
        <div class="countdown-text">
            <h3>NIGHT MARKET CLOSES IN</h3>
            <p>After this, listings reset. Don't miss out on discounted skins.</p>
        </div>
        <div class="countdown-timer">
            <div class="time-block">
                <span class="time-value" id="cd-days">00</span>
                <span class="time-label">Days</span>
            </div>
            <div class="time-block">
                <span class="time-value" id="cd-hours">00</span>
                <span class="time-label">Hours</span>
            </div>
            <div class="time-block">
                <span class="time-value" id="cd-mins">00</span>
                <span class="time-label">Mins</span>
            </div>
            <div class="time-block">
                <span class="time-value" id="cd-secs">00</span>
                <span class="time-label">Secs</span>
            </div>
        </div>
    </div>

    <div class="section-header">
        <h2 class="section-title">Featured Listings</h2>
        <a href="market.php" class="section-link">View All &rarr;</a>
    </div>

    <?php if (empty($featured)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"></div>
            <h3>No Active Listings Yet</h3>
            <p>Be the first to list an item on the Night Market.</p>
            <a href="<?= isLoggedIn() ? 'listing.php' : 'register.php' ?>" class="btn btn-primary">
                <?= isLoggedIn() ? 'List an Item' : 'Get Started' ?>
            </a>
        </div>
    <?php else: ?>
        <div class="items-grid">
            <?php foreach ($featured as $item): ?>
                <a href="item_detail.php?id=<?= $item['id'] ?>" class="item-card" data-category="<?= $item['category'] ?>">
                    <div class="item-card-image">
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        <div class="rarity-bar <?= $item['rarity'] ?>"></div>
                        <span class="rarity-badge <?= $item['rarity'] ?>"><?= ucfirst($item['rarity']) ?></span>
                    </div>
                    <div class="item-card-body">
                        <p class="item-card-name"><?= htmlspecialchars($item['name']) ?></p>
                        <p class="item-card-category"><?= ucfirst($item['category']) ?></p>
                    </div>
                    <div class="item-card-footer">
                        <div>
                            <?php if ($item['discount_percent'] > 0): ?>
                                <p class="price-original">PHP <?= number_format($item['original_price'], 2) ?></p>
                            <?php endif; ?>
                            <p class="price-current">PHP <?= number_format($item['price'], 2) ?></p>
                        </div>
                        <div style="text-align:right">
                            <?php if ($item['discount_percent'] > 0): ?>
                                <span class="discount-tag">-<?= $item['discount_percent'] ?>%</span>
                            <?php endif; ?>
                            <p class="seller-info">by <?= htmlspecialchars($item['seller']) ?></p>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

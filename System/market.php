<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$category = $_GET['category'] ?? 'all';
$sort     = $_GET['sort']     ?? 'newest';
$search   = trim($_GET['search'] ?? '');

$where  = ["l.status = 'active'", "l.expires_at > NOW()"];
$params = [];

if ($category !== 'all') {
    $where[]  = "i.category = ?";
    $params[] = $category;
}

if ($search) {
    $where[]  = "i.name LIKE ?";
    $params[] = "%$search%";
}

$orderBy = match($sort) {
    'price_asc'  => 'l.price ASC',
    'price_desc' => 'l.price DESC',
    'discount'   => 'l.discount_percent DESC',
    'expiry'     => 'l.expires_at ASC',
    default      => 'l.created_at DESC',
};

$sql = "
    SELECT l.*, i.name, i.image, i.rarity, i.category, i.description,
           u.username as seller
    FROM listings l
    JOIN items i ON l.item_id = i.id
    JOIN users u ON l.seller_id = u.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY $orderBy
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container page-content">

    <div class="section-header">
        <h1 class="section-title">Night Market</h1>
        <span style="color:var(--text-muted);font-size:14px"><?= count($listings) ?> listings found</span>
    </div>

    <!-- Filters -->
    <form id="filter-form" method="GET" action="">
        <div class="filters-bar">
            <button type="submit" name="category" value="all"
                    class="filter-btn <?= $category==='all'?'active':'' ?>">All</button>
            <?php foreach (['weapon','agent','card','spray','buddy','other'] as $cat): ?>
                <button type="submit" name="category" value="<?= $cat ?>"
                        class="filter-btn <?= $category===$cat?'active':'' ?>">
                    <?= ucfirst($cat) ?>
                </button>
            <?php endforeach; ?>

            <div class="filter-search">
                <input type="text" name="search" id="item-search"
                       placeholder="Search items..." value="<?= htmlspecialchars($search) ?>">
                <select name="sort" id="sort-select" class="form-control" style="width:auto">
                    <option value="newest"     <?= $sort==='newest'?'selected':''     ?>>Newest</option>
                    <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sort==='price_desc'?'selected':''?>>Price: High to Low</option>
                    <option value="discount"   <?= $sort==='discount'?'selected':''  ?>>Biggest Discount</option>
                    <option value="expiry"     <?= $sort==='expiry'?'selected':''    ?>>Expiring Soon</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Search</button>
            </div>

            <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
        </div>
    </form>

    <?php if (empty($listings)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"></div>
            <h3>No Listings Found</h3>
            <p>Try adjusting your filters or check back later.</p>
            <a href="market.php" class="btn btn-primary">Clear Filters</a>
        </div>
    <?php else: ?>
        <div class="items-grid">
            <?php foreach ($listings as $listing): ?>
                <a href="item_detail.php?id=<?= $listing['id'] ?>" class="item-card"
                   data-category="<?= $listing['category'] ?>">
                    <div class="item-card-image">
                        <img src="<?= htmlspecialchars($listing['image']) ?>"
                             alt="<?= htmlspecialchars($listing['name']) ?>"
                             onerror="this.src='images/placeholder/item_default.jpg'">
                        <div class="rarity-bar <?= $listing['rarity'] ?>"></div>
                        <span class="rarity-badge <?= $listing['rarity'] ?>"><?= ucfirst($listing['rarity']) ?></span>
                    </div>
                    <div class="item-card-body">
                        <p class="item-card-name"><?= htmlspecialchars($listing['name']) ?></p>
                        <p class="item-card-category"><?= ucfirst($listing['category']) ?></p>
                        <p style="font-size:12px;color:var(--text-muted)">
                            Expires <?= date('M j', strtotime($listing['expires_at'])) ?>
                        </p>
                    </div>
                    <div class="item-card-footer">
                        <div>
                            <?php if ($listing['discount_percent'] > 0): ?>
                                <p class="price-original">PHP <?= number_format($listing['original_price'], 2) ?></p>
                            <?php endif; ?>
                            <p class="price-current">PHP <?= number_format($listing['price'], 2) ?></p>
                        </div>
                        <div style="text-align:right">
                            <?php if ($listing['discount_percent'] > 0): ?>
                                <span class="discount-tag">-<?= $listing['discount_percent'] ?>%</span>
                            <?php endif; ?>
                            <p class="seller-info">by <?= htmlspecialchars($listing['seller']) ?></p>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

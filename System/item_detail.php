<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: market.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT l.*, i.name, i.image, i.rarity, i.category, i.description,
           u.username as seller, u.id as seller_id
    FROM listings l
    JOIN items i ON l.item_id = i.id
    JOIN users u ON l.seller_id = u.id
    WHERE l.id = ? AND l.status = 'active'
");
$stmt->execute([$id]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: market.php');
    exit;
}

$user = currentUser();
$canBuy = isLoggedIn() && $user['id'] != $listing['seller_id'];

include 'includes/header.php';
?>

<div class="container page-content">
    <a href="market.php" style="display:inline-flex;align-items:center;gap:8px;color:var(--text-muted);font-size:14px;margin-bottom:32px">
        &larr; Back to Market
    </a>

    <div style="display:grid;grid-template-columns:1fr 420px;gap:40px;align-items:start">

        <!-- Item Image & Info -->
        <div>
            <div style="position:relative;border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--border-color);background:var(--bg-elevated)">
                <img src="<?= htmlspecialchars($listing['image']) ?>"
                     alt="<?= htmlspecialchars($listing['name']) ?>"
                     style="width:100%;aspect-ratio:16/9;object-fit:cover"
                     onerror="this.src='images/placeholder/item_default.jpg'">
                <div class="rarity-bar <?= $listing['rarity'] ?>" style="height:5px"></div>
                <span class="rarity-badge <?= $listing['rarity'] ?>" style="top:16px;left:16px;font-size:13px;padding:5px 14px">
                    <?= ucfirst($listing['rarity']) ?>
                </span>
            </div>

            <div class="card" style="margin-top:24px">
                <div class="card-header">
                    <span class="card-title">Item Description</span>
                </div>
                <div class="card-body">
                    <p style="color:var(--text-secondary);line-height:1.8">
                        <?= nl2br(htmlspecialchars($listing['description'])) ?>
                    </p>

                    <div style="display:flex;gap:32px;margin-top:20px;padding-top:20px;border-top:1px solid var(--border-color)">
                        <div>
                            <p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Category</p>
                            <p style="font-family:var(--font-display);font-weight:700"><?= ucfirst($listing['category']) ?></p>
                        </div>
                        <div>
                            <p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Rarity</p>
                            <p class="rarity-badge <?= $listing['rarity'] ?>"><?= ucfirst($listing['rarity']) ?></p>
                        </div>
                        <div>
                            <p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Listed</p>
                            <p style="font-size:14px"><?= date('M j, Y', strtotime($listing['created_at'])) ?></p>
                        </div>
                        <div>
                            <p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Expires</p>
                            <p style="font-size:14px;color:var(--accent-red)"><?= date('M j, Y', strtotime($listing['expires_at'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Purchase Panel -->
        <div>
            <div class="card" style="position:sticky;top:90px">
                <div class="card-header">
                    <span class="card-title">Purchase</span>
                    <span class="status-badge status-active">Available</span>
                </div>
                <div class="card-body">
                    <h2 style="font-family:var(--font-display);font-size:24px;font-weight:800;margin-bottom:8px">
                        <?= htmlspecialchars($listing['name']) ?>
                    </h2>

                    <p style="color:var(--text-muted);font-size:14px;margin-bottom:24px">
                        Sold by <strong style="color:var(--text-primary)"><?= htmlspecialchars($listing['seller']) ?></strong>
                    </p>

                    <div style="background:var(--bg-elevated);border:1px solid var(--border-color);border-radius:var(--radius-md);padding:20px;margin-bottom:24px">
                        <?php if ($listing['discount_percent'] > 0): ?>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                                <span style="color:var(--text-muted);font-size:14px">Original Price</span>
                                <span style="text-decoration:line-through;color:var(--text-muted)">
                                    PHP <?= number_format($listing['original_price'], 2) ?>
                                </span>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                                <span style="color:var(--text-muted);font-size:14px">Discount</span>
                                <span class="discount-tag">-<?= $listing['discount_percent'] ?>%</span>
                            </div>
                            <hr style="border-color:var(--border-color);margin:12px 0">
                        <?php endif; ?>
                        <div style="display:flex;justify-content:space-between;align-items:center">
                            <span style="font-family:var(--font-display);font-size:14px;letter-spacing:1px">YOU PAY</span>
                            <span style="font-family:var(--font-display);font-size:28px;font-weight:800;color:var(--accent-gold)">
                                PHP <?= number_format($listing['price'], 2) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Countdown -->
                    <div id="countdown" data-end="<?= $listing['expires_at'] ?>"
                         style="text-align:center;margin-bottom:20px">
                        <p style="font-size:12px;color:var(--text-muted);margin-bottom:8px">LISTING EXPIRES IN</p>
                        <div style="display:flex;justify-content:center;gap:8px">
                            <div class="time-block" style="min-width:50px;padding:8px 12px">
                                <span class="time-value" id="cd-days" style="font-size:20px">--</span>
                                <span class="time-label">D</span>
                            </div>
                            <div class="time-block" style="min-width:50px;padding:8px 12px">
                                <span class="time-value" id="cd-hours" style="font-size:20px">--</span>
                                <span class="time-label">H</span>
                            </div>
                            <div class="time-block" style="min-width:50px;padding:8px 12px">
                                <span class="time-value" id="cd-mins" style="font-size:20px">--</span>
                                <span class="time-label">M</span>
                            </div>
                            <div class="time-block" style="min-width:50px;padding:8px 12px">
                                <span class="time-value" id="cd-secs" style="font-size:20px">--</span>
                                <span class="time-label">S</span>
                            </div>
                        </div>
                    </div>

                    <?php if (!isLoggedIn()): ?>
                        <a href="login.php?redirect=item_detail.php?id=<?= $id ?>" class="btn btn-primary btn-block btn-lg">
                            Sign In to Buy
                        </a>
                    <?php elseif (!$canBuy): ?>
                        <div class="alert alert-info">This is your own listing.</div>
                        <a href="listing.php" class="btn btn-ghost btn-block">Manage Listings</a>
                    <?php else: ?>
                        <a href="checkout.php?id=<?= $listing['id'] ?>" class="btn btn-gold btn-block btn-lg">
                            Buy Now
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

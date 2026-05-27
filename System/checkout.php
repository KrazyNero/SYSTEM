<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user      = currentUser();
$listingId = (int)($_GET['id'] ?? 0);

if (!$listingId) {
    header('Location: market.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT l.*, i.name, i.image, i.rarity, i.category, i.description,
           u.username as seller, u.id as seller_id
    FROM listings l
    JOIN items i ON l.item_id = i.id
    JOIN users u ON l.seller_id = u.id
    WHERE l.id = ? AND l.status = 'active' AND l.expires_at > NOW()
");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: market.php');
    exit;
}

if ($listing['seller_id'] == $user['id']) {
    header('Location: market.php');
    exit;
}

// Platform fee
$fee          = $listing['price'] * 0.05;
$total        = $listing['price'] + $fee;
$userBalance  = $user['balance'];

include 'includes/header.php';
?>

<div class="container page-content">

    <a href="item_detail.php?id=<?= $listingId ?>"
       style="display:inline-flex;align-items:center;gap:8px;color:var(--text-muted);font-size:14px;margin-bottom:32px">
        &larr; Back to Item
    </a>

    <div class="section-header">
        <h1 class="section-title">Checkout</h1>
    </div>

    <div class="checkout-grid">
        <!-- Payment Methods -->
        <div>
            <div class="card" style="margin-bottom:24px">
                <div class="card-header">
                    <span class="card-title">Select Payment Method</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="payment.php" id="checkout-form">
                        <input type="hidden" name="listing_id" value="<?= $listingId ?>">

                        <div class="payment-methods">

                            <!-- GCash -->
                            <label class="payment-option" id="opt-gcash">
                                <input type="radio" name="method" value="gcash" required>
                                <div class="payment-option-icon">
                                    <span class="payment-logo-gcash">GCash</span>
                                </div>
                                <div class="payment-option-info">
                                    <h4>GCash</h4>
                                    <p>Pay via GCash mobile wallet (via PayMongo)</p>
                                </div>
                            </label>

                            <!-- PayPal -->
                            <label class="payment-option" id="opt-paypal">
                                <input type="radio" name="method" value="paypal" required>
                                <div class="payment-option-icon">
                                    <span class="payment-logo-paypal">PayPal</span>
                                </div>
                                <div class="payment-option-info">
                                    <h4>PayPal</h4>
                                    <p>Pay securely with your PayPal account</p>
                                </div>
                            </label>

                            <!-- Wallet -->
                            <label class="payment-option <?= $userBalance < $total ? '' : '' ?>" id="opt-wallet">
                                <input type="radio" name="method" value="wallet" required
                                       <?= $userBalance < $total ? 'disabled' : '' ?>>
                                <div class="payment-option-icon">
                                    <span class="payment-logo-wallet">Wallet</span>
                                </div>
                                <div class="payment-option-info">
                                    <h4>Night Market Wallet</h4>
                                    <p>Balance: <strong style="color:var(--accent-gold)">PHP <?= number_format($userBalance, 2) ?></strong>
                                        <?= $userBalance < $total ? '<span style="color:var(--accent-red)">(Insufficient)</span>' : '<span style="color:#4caf50">(Sufficient)</span>' ?>
                                    </p>
                                </div>
                            </label>

                        </div>

                        <div style="margin-top:28px">
                            <button type="submit" class="btn btn-gold btn-block btn-lg">
                                Proceed to Payment &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <div class="order-summary-header">Order Summary</div>

            <div class="order-summary-item">
                <img src="<?= htmlspecialchars($listing['image']) ?>"
                     alt="<?= htmlspecialchars($listing['name']) ?>"
                     class="order-summary-img"
                     onerror="this.src='images/placeholder/item_default.jpg'">
                <div class="order-summary-details">
                    <p class="order-summary-name"><?= htmlspecialchars($listing['name']) ?></p>
                    <p class="order-summary-meta">
                        <?= ucfirst($listing['category']) ?> &middot; <?= ucfirst($listing['rarity']) ?>
                    </p>
                    <p class="order-summary-meta">Sold by <?= htmlspecialchars($listing['seller']) ?></p>
                </div>
            </div>

            <div class="order-totals">
                <div class="total-row">
                    <span>Item Price</span>
                    <span>PHP <?= number_format($listing['price'], 2) ?></span>
                </div>
                <div class="total-row">
                    <span>Platform Fee (5%)</span>
                    <span>PHP <?= number_format($fee, 2) ?></span>
                </div>
                <div class="total-row grand">
                    <span>Total</span>
                    <span>PHP <?= number_format($total, 2) ?></span>
                </div>
            </div>

            <div style="padding:0 20px 20px">
                <?php if ($listing['discount_percent'] > 0): ?>
                    <div class="alert alert-success" style="font-size:12px">
                        You're saving PHP <?= number_format($listing['original_price'] - $listing['price'], 2) ?>
                        (<?= $listing['discount_percent'] ?>% Night Market discount)
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

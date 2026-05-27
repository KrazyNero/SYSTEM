<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$listingId = (int)($_GET['listing_id'] ?? 0);

// Mark any pending transaction as failed
if ($listingId) {
    $user = currentUser();
    $pdo->prepare("
        UPDATE transactions SET status='failed'
        WHERE listing_id=? AND buyer_id=? AND status='pending'
    ")->execute([$listingId, $user['id']]);
}

include 'includes/header.php';
?>

<div class="container page-content">
    <div style="max-width:480px;margin:0 auto;text-align:center">
        <div style="width:80px;height:80px;background:rgba(255,70,85,0.15);border:2px solid var(--accent-red);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px">
            <div style="font-size:32px;font-weight:700;color:var(--accent-red)">X</div>
        </div>

        <h1 style="font-family:var(--font-display);font-size:32px;font-weight:800;color:var(--accent-red);margin-bottom:8px">
            PAYMENT CANCELLED
        </h1>
        <p style="color:var(--text-secondary);margin-bottom:32px">
            Your payment was cancelled or failed. No charges were made. The item is still available.
        </p>

        <div style="display:flex;gap:12px;justify-content:center">
            <?php if ($listingId): ?>
                <a href="checkout.php?id=<?= $listingId ?>" class="btn btn-primary">Try Again</a>
            <?php endif; ?>
            <a href="market.php" class="btn btn-ghost">Back to Market</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

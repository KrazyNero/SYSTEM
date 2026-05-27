<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user      = currentUser();
$listingId = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
$method    = $_GET['method'] ?? $_POST['method'] ?? '';
$orderId   = $_GET['order_id'] ?? $_POST['order_id'] ?? '';

if (!$listingId) {
    header('Location: market.php');
    exit;
}

// For PayPal / GCash (not wallet — wallet is processed in payment.php)
if (in_array($method, ['paypal','gcash'])) {
    $stmt = $pdo->prepare("
        SELECT l.*, inv.id as inv_id
        FROM listings l
        JOIN inventory inv ON l.inventory_id = inv.id
        WHERE l.id = ? AND l.status = 'active'
    ");
    $stmt->execute([$listingId]);
    $listing = $stmt->fetch();

    if ($listing) {
        $pdo->beginTransaction();
        try {
            $fee            = $listing['price'] * 0.05;
            $total          = $listing['price'] + $fee;
            $sellerReceives = $listing['price'] * 0.95;

            $pdo->prepare("UPDATE listings SET status='sold' WHERE id=?")->execute([$listingId]);
            $pdo->prepare("UPDATE inventory SET user_id=? WHERE id=?")->execute([$user['id'], $listing['inv_id']]);
            $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id=?")->execute([$sellerReceives, $listing['seller_id']]);

            // Update or insert transaction
            $existing = $pdo->prepare("SELECT id FROM transactions WHERE listing_id=? AND buyer_id=? AND status='pending'");
            $existing->execute([$listingId, $user['id']]);
            $existTx = $existing->fetch();

            if ($existTx) {
                $pdo->prepare("UPDATE transactions SET status='completed', payment_reference=? WHERE id=?")
                    ->execute([$orderId ?: ('REF-'.time()), $existTx['id']]);
            } else {
                $pdo->prepare("
                    INSERT INTO transactions (buyer_id, seller_id, listing_id, amount, payment_method, payment_reference, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'completed')
                ")->execute([$user['id'], $listing['seller_id'], $listingId, $total, $method, $orderId ?: ('REF-'.time())]);
            }

            addNotification($pdo, $user['id'],           "Purchase complete! \"{$listing['name']}\" added to your inventory.");
            addNotification($pdo, $listing['seller_id'], "Your item \"{$listing['name']}\" was sold. PHP ".number_format($sellerReceives,2)." credited.");

            $pdo->commit();
            refreshSession($pdo, $user['id']);

        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }
}

// Get transaction details
$tx = $pdo->prepare("
    SELECT t.*, i.name as item_name, i.image as item_image, i.rarity
    FROM transactions t
    JOIN listings l ON t.listing_id = l.id
    JOIN items i    ON l.item_id = i.id
    WHERE t.listing_id = ? AND t.buyer_id = ?
    ORDER BY t.created_at DESC LIMIT 1
");
$tx->execute([$listingId, $user['id']]);
$tx = $tx->fetch();

include 'includes/header.php';
?>

<div class="container page-content">
    <div style="max-width:560px;margin:0 auto;text-align:center">

        <div style="width:80px;height:80px;background:rgba(76,175,80,0.15);border:2px solid #4caf50;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px">
            <div style="width:32px;height:32px;border-right:3px solid #4caf50;border-bottom:3px solid #4caf50;transform:rotate(45deg);margin-top:-8px"></div>
        </div>

        <h1 style="font-family:var(--font-display);font-size:36px;font-weight:800;color:#4caf50;letter-spacing:2px;margin-bottom:8px">
            PURCHASE COMPLETE
        </h1>
        <p style="color:var(--text-secondary);margin-bottom:32px">
            Your item has been added to your inventory. The seller has been notified.
        </p>

        <?php if ($tx): ?>
            <div class="card" style="text-align:left;margin-bottom:24px">
                <div class="card-body">
                    <div style="display:flex;gap:16px;align-items:center;margin-bottom:20px">
                        <img src="<?= htmlspecialchars($tx['item_image']) ?>"
                             alt="" style="width:80px;height:60px;object-fit:cover;border-radius:var(--radius-sm);background:var(--bg-elevated)">
                        <div>
                            <h3 style="font-family:var(--font-display);font-size:18px;font-weight:700"><?= htmlspecialchars($tx['item_name']) ?></h3>
                            <span class="rarity-badge <?= $tx['rarity'] ?>"><?= ucfirst($tx['rarity']) ?></span>
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:10px;border-top:1px solid var(--border-color);padding-top:16px">
                        <div style="display:flex;justify-content:space-between;font-size:14px">
                            <span style="color:var(--text-muted)">Amount Paid</span>
                            <span style="color:var(--accent-gold);font-family:var(--font-display);font-weight:700">PHP <?= number_format($tx['amount'], 2) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:14px">
                            <span style="color:var(--text-muted)">Payment Method</span>
                            <span style="text-transform:uppercase"><?= htmlspecialchars($tx['payment_method']) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:14px">
                            <span style="color:var(--text-muted)">Reference</span>
                            <span style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($tx['payment_reference']) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:14px">
                            <span style="color:var(--text-muted)">Status</span>
                            <span class="status-badge status-completed">Completed</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div style="display:flex;gap:12px;justify-content:center">
            <a href="inventory.php" class="btn btn-primary">View Inventory</a>
            <a href="market.php" class="btn btn-ghost">Back to Market</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

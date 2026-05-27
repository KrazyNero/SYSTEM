<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$user = currentUser();
refreshSession($pdo, $user['id']);
$user = currentUser();

// Stats
$inventoryCount = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE user_id = ?");
$inventoryCount->execute([$user['id']]);
$inventoryCount = $inventoryCount->fetchColumn();

$activeListings = $pdo->prepare("SELECT COUNT(*) FROM listings WHERE seller_id = ? AND status='active'");
$activeListings->execute([$user['id']]);
$activeListings = $activeListings->fetchColumn();

$totalSales = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE seller_id = ? AND status='completed'");
$totalSales->execute([$user['id']]);
$totalSales = $totalSales->fetchColumn();

$totalPurchases = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE buyer_id = ? AND status='completed'");
$totalPurchases->execute([$user['id']]);
$totalPurchases = $totalPurchases->fetchColumn();

// Recent transactions
$stmt = $pdo->prepare("
    SELECT t.*, i.name as item_name, i.image as item_image,
           s.username as seller_name, b.username as buyer_name
    FROM transactions t
    JOIN listings l  ON t.listing_id  = l.id
    JOIN items i     ON l.item_id     = i.id
    JOIN users s     ON t.seller_id   = s.id
    JOIN users b     ON t.buyer_id    = b.id
    WHERE t.buyer_id = ? OR t.seller_id = ?
    ORDER BY t.created_at DESC LIMIT 10
");
$stmt->execute([$user['id'], $user['id']]);
$recentTx = $stmt->fetchAll();

// Notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

// Mark notifications read
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user['id']]);

include 'includes/header.php';
?>

<div class="container page-content">

    <div class="section-header">
        <h1 class="section-title">Dashboard</h1>
        <span style="color:var(--text-muted);font-size:14px">Welcome back, <strong><?= htmlspecialchars($user['username']) ?></strong></span>
    </div>

    <!-- Stat Cards -->
    <div class="dashboard-grid">
        <div class="stat-card gold">
            <div class="stat-card-label">Wallet Balance</div>
            <div class="stat-card-value gold">PHP <?= number_format($user['balance'], 2) ?></div>
            <a href="topup.php" style="font-size:12px;color:var(--accent-gold);margin-top:8px;display:block">Top Up &rarr;</a>
        </div>
        <div class="stat-card red">
            <div class="stat-card-label">Inventory Items</div>
            <div class="stat-card-value red"><?= $inventoryCount ?></div>
            <a href="inventory.php" style="font-size:12px;color:var(--accent-red);margin-top:8px;display:block">View Inventory &rarr;</a>
        </div>
        <div class="stat-card blue">
            <div class="stat-card-label">Active Listings</div>
            <div class="stat-card-value blue"><?= $activeListings ?></div>
            <a href="listing.php" style="font-size:12px;color:var(--accent-blue);margin-top:8px;display:block">Manage &rarr;</a>
        </div>
        <div class="stat-card purple">
            <div class="stat-card-label">Total Sales</div>
            <div class="stat-card-value" style="color:var(--accent-purple)">PHP <?= number_format($totalSales, 2) ?></div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 300px;gap:32px;align-items:start">

        <!-- Recent Transactions -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Recent Transactions</span>
            </div>
            <div style="overflow-x:auto">
                <?php if (empty($recentTx)): ?>
                    <div class="empty-state" style="padding:40px">
                        <p>No transactions yet.</p>
                        <a href="market.php" class="btn btn-primary btn-sm">Shop Now</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTx as $tx): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:10px">
                                            <img src="<?= htmlspecialchars($tx['item_image']) ?>"
                                                 alt="" style="width:40px;height:30px;object-fit:cover;border-radius:4px;background:var(--bg-elevated)">
                                            <span><?= htmlspecialchars($tx['item_name']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($tx['buyer_id'] == $user['id']): ?>
                                            <span class="status-badge status-active">Bought</span>
                                        <?php else: ?>
                                            <span class="status-badge status-completed">Sold</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:var(--accent-gold);font-weight:700">
                                        PHP <?= number_format($tx['amount'], 2) ?>
                                    </td>
                                    <td style="text-transform:uppercase;font-size:12px">
                                        <?= htmlspecialchars($tx['payment_method']) ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $tx['status'] ?>">
                                            <?= ucfirst($tx['status']) ?>
                                        </span>
                                    </td>
                                    <td style="color:var(--text-muted);font-size:13px">
                                        <?= date('M j, Y', strtotime($tx['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notifications -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Notifications</span>
            </div>
            <div class="card-body" style="padding:0">
                <?php if (empty($notifications)): ?>
                    <div style="padding:24px;text-align:center;color:var(--text-muted);font-size:14px">
                        No notifications.
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $notif): ?>
                        <div style="padding:14px 20px;border-bottom:1px solid var(--border-color);font-size:13px;color:var(--text-secondary)">
                            <p><?= htmlspecialchars($notif['message']) ?></p>
                            <p style="font-size:11px;color:var(--text-muted);margin-top:4px">
                                <?= date('M j, g:i A', strtotime($notif['created_at'])) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
